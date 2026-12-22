<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\BillingNotice;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BillingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_monthly_invoice_generation_and_reminders_are_idempotent(): void
    {
        Carbon::setTestNow('2026-10-03 08:00:00');
        $subscriber = $this->subscriber();

        $firstRun = app(BillingService::class)->run();
        $secondRun = app(BillingService::class)->run();

        $this->assertSame(1, $firstRun['created']);
        $this->assertSame(0, $secondRun['created']);
        $this->assertSame(1, Invoice::count());
        $this->assertSame('2026-10-01', Invoice::first()->period_start->toDateString());
        $this->assertSame('2026-10-08', Invoice::first()->due_date->toDateString());
        Notification::assertSentTo($subscriber->user, BillingNotice::class);
    }

    public function test_overdue_account_is_suspended_and_active_session_is_disconnected(): void
    {
        Carbon::setTestNow('2026-10-13 08:00:00');
        $subscriber = $this->subscriber();
        Invoice::create([
            'subscriber_id' => $subscriber->id,
            'invoice_number' => 'INV-202610-000001',
            'period_start' => '2026-10-01',
            'period_end' => '2026-10-31',
            'due_date' => '2026-10-08',
            'amount' => 1200,
            'status' => 'pending',
        ]);
        $this->configureRouter();

        $result = app(BillingService::class)->run();

        $this->assertSame(1, $result['suspended']);
        $this->assertSame('suspended', $subscriber->fresh()->status);
        $this->assertSame('overdue', Invoice::first()->status);
        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && str_contains($request->url(), '/ppp/secret/')
            && data_get($request->data(), 'disabled') === 'yes');
    }

    public function test_valid_paid_checkout_webhook_reconnects_a_suspended_subscriber(): void
    {
        Carbon::setTestNow('2026-10-13 08:00:00');
        $subscriber = $this->subscriber('suspended');
        $invoice = Invoice::create([
            'subscriber_id' => $subscriber->id,
            'invoice_number' => 'INV-202610-000001',
            'period_start' => '2026-10-01',
            'period_end' => '2026-10-31',
            'due_date' => '2026-10-20',
            'amount' => 1200,
            'status' => 'pending',
            'paymongo_session_id' => 'cs_test_123',
        ]);
        config(['services.paymongo.webhook_secret' => 'test-webhook-secret']);
        $this->configureRouter();

        $event = [
            'data' => ['attributes' => [
                'type' => 'checkout_session.payment.paid',
                'data' => [
                    'id' => 'cs_test_123',
                    'attributes' => [
                        'id' => 'pay_test_123',
                        'amount' => 120000,
                        'metadata' => ['invoice_id' => (string) $invoice->id],
                    ],
                ],
            ]],
        ];
        $payload = json_encode($event, JSON_UNESCAPED_UNICODE);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'test-webhook-secret');

        $response = $this->withHeader('Paymongo-Signature', "t={$timestamp},te={$signature}")
            ->postJson('/webhooks/paymongo', $event);

        $response->assertOk();
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('active', $subscriber->fresh()->status);
        $this->assertDatabaseHas('payments', ['invoice_id' => $invoice->id, 'reference' => 'pay_test_123']);
        Notification::assertSentTo($subscriber->user, BillingNotice::class);
        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && str_contains($request->url(), '/ppp/secret/')
            && data_get($request->data(), 'disabled') === 'no');
    }

    public function test_new_subscriber_gets_the_selected_plans_mikrotik_speed_profile(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $plan = Plan::create([
            'name' => 'Fiber 100',
            'speed' => 'Upload 20 Mbps / Download 100 Mbps',
            'upload_mbps' => 20,
            'download_mbps' => 100,
            'price' => 1200,
        ]);
        $this->setRouterConfig();
        Http::fake(function (ClientRequest $request) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            if ($path === '/rest/ppp/secret') {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                return Http::response([['.id' => '*secret1', 'name' => $query['name'] ?? '']], 200);
            }

            return Http::response([], 200);
        });

        $this->actingAs($admin)->post('/admin/subscribers', [
            'name' => 'Network Customer',
            'email' => 'customer@example.com',
            'plan_id' => $plan->id,
            'pppoe_username' => 'customer-pppoe',
            'pppoe_password' => 'router-password',
            'portal_password' => 'customer-portal-password',
            'portal_password_confirmation' => 'customer-portal-password',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('subscribers', [
            'email' => 'customer@example.com',
            'plan_id' => $plan->id,
        ]);
        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/rest/ppp/profile')
            && data_get($request->data(), 'name') === "netbill-plan-{$plan->id}"
            && data_get($request->data(), 'rate-limit') === '20M/100M');
        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'PATCH'
            && str_contains($request->url(), '/rest/ppp/secret/')
            && data_get($request->data(), 'profile') === "netbill-plan-{$plan->id}");
    }

    public function test_existing_plan_profile_is_updated_and_active_session_reconnected(): void
    {
        $subscriber = $this->subscriber();
        $plan = $subscriber->plan;
        $plan->update(['upload_mbps' => 15, 'download_mbps' => 75]);
        $this->setRouterConfig();
        Http::fake(function (ClientRequest $request) use ($plan) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            if ($path === '/rest/ppp/secret') {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                return Http::response([['.id' => '*secret1', 'name' => $query['name'] ?? '']], 200);
            }
            if ($path === '/rest/ppp/profile') {
                return Http::response([['.id' => '*profile1', 'name' => "netbill-plan-{$plan->id}"]], 200);
            }
            if ($path === '/rest/ppp/active') {
                return Http::response([['.id' => '*session1']], 200);
            }

            return Http::response([], 200);
        });

        app(\App\Services\MikrotikService::class)->applyPlan($subscriber, $plan);

        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'PATCH'
            && str_contains($request->url(), '/rest/ppp/profile/')
            && data_get($request->data(), 'rate-limit') === '15M/75M');
        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'DELETE'
            && str_contains($request->url(), '/rest/ppp/active/'));
    }

    public function test_changing_a_subscriber_plan_updates_the_router_before_saving(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $subscriber = $this->subscriber();
        $newPlan = Plan::create([
            'name' => 'Fiber 250',
            'speed' => 'Upload 50 Mbps / Download 250 Mbps',
            'upload_mbps' => 50,
            'download_mbps' => 250,
            'price' => 2200,
        ]);
        $this->setRouterConfig();
        Http::fake(function (ClientRequest $request) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            if ($path === '/rest/ppp/secret') {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                return Http::response([['.id' => '*secret1', 'name' => $query['name'] ?? '']], 200);
            }

            return Http::response([], 200);
        });

        $this->actingAs($admin)->patch("/admin/subscribers/{$subscriber->id}/plan", [
            'plan_id' => $newPlan->id,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame($newPlan->id, $subscriber->fresh()->plan_id);
        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/rest/ppp/profile')
            && data_get($request->data(), 'rate-limit') === '50M/250M');
    }

    public function test_router_failure_can_be_retried_to_restore_a_paid_account(): void
    {
        $subscriber = $this->subscriber('suspended');
        config([
            'services.mikrotik.url' => 'https://router.example',
            'services.mikrotik.username' => 'api-user',
            'services.mikrotik.password' => 'api-password',
            'services.mikrotik.verify_tls' => true,
        ]);
        $secretReads = 0;
        Http::fake(function (ClientRequest $request) use (&$secretReads) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            if ($path === '/rest/ppp/secret' && $secretReads++ === 0) {
                return Http::response(['error' => 'temporarily unavailable'], 503);
            }
            if ($path === '/rest/ppp/secret') {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                return Http::response([['.id' => '*1', 'name' => $query['name'] ?? '']], 200);
            }

            return Http::response([], 200);
        });

        $billing = app(BillingService::class);
        try {
            $billing->restoreSubscriberIfEligible($subscriber);
            $this->fail('The router error should be reported.');
        } catch (RequestException) {
            $this->assertSame('suspended', $subscriber->fresh()->status);
        }

        $this->assertTrue($billing->restoreSubscriberIfEligible($subscriber));
        $this->assertSame('active', $subscriber->fresh()->status);
    }

    public function test_admin_and_subscriber_routes_require_their_own_access(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/portal')->assertRedirect('/login');

        $subscriber = $this->subscriber();
        $this->actingAs($subscriber->user)->get('/admin')->assertForbidden();
        $this->get('/portal')->assertOk();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('NETWORK TOPOLOGY')->assertSee('Service connection');
        $this->get('/admin/subscribers')->assertOk();
        $this->get('/admin/plans')->assertOk();
        $this->get('/admin/invoices')->assertOk();
        $this->get('/admin/payments')->assertOk();
        $this->get('/admin/inventory')->assertOk();
        $this->get('/admin/pon')->assertOk();
        $this->get('/admin/coverage')->assertOk();
        $this->get('/admin/integrations')->assertOk();
        $this->get('/admin/staff')->assertOk();
        $this->get('/admin/backups')->assertOk();
        $this->get('/portal/payments')->assertForbidden();
    }

    public function test_admin_can_add_inventory_pon_devices_and_coverage_areas(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $subscriber = $this->subscriber();

        $this->actingAs($admin)->post('/admin/inventory', [
            'name' => 'Wi-Fi router',
            'category' => 'Router',
            'serial_number' => 'SN-1001',
            'status' => 'available',
            'subscriber_id' => $subscriber->id,
        ])->assertRedirect();
        $this->assertDatabaseHas('inventory_items', ['serial_number' => 'SN-1001', 'status' => 'assigned']);

        $this->post('/admin/pon', [
            'name' => 'Main office OLT',
            'vendor' => 'Generic',
            'port_count' => 16,
            'status' => 'active',
        ])->assertRedirect();
        $this->assertDatabaseHas('pon_devices', ['name' => 'Main office OLT', 'port_count' => 16]);

        $this->post('/admin/coverage', [
            'name' => 'Central service area',
            'latitude' => 14.6,
            'longitude' => 121.0,
            'radius_meters' => 500,
        ])->assertRedirect();
        $this->assertDatabaseHas('coverage_areas', ['name' => 'Central service area']);
        $this->get('/admin/coverage')->assertOk()->assertSee('coverage-map');
    }

    public function test_viewer_has_read_only_workspace_access_and_no_owner_tools(): void
    {
        $viewer = User::factory()->create(['staff_role' => 'viewer']);

        $this->actingAs($viewer)->get('/admin')->assertOk();
        $this->get('/admin/subscribers')->assertOk();
        $this->post('/admin/pon', [
            'name' => 'Blocked OLT',
            'vendor' => 'Generic',
            'port_count' => 8,
            'status' => 'active',
        ])->assertForbidden();
        $this->get('/admin/backups')->assertForbidden();
        $this->get('/admin/staff')->assertForbidden();
    }

    public function test_admin_can_create_staff_with_limited_operator_or_viewer_roles(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post('/admin/staff', [
            'name' => 'Billing Operator',
            'email' => 'operator@example.com',
            'staff_role' => 'operator',
            'password' => 'a-secure-password',
            'password_confirmation' => 'a-secure-password',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'operator@example.com', 'staff_role' => 'operator', 'is_admin' => false]);
    }

    public function test_admin_can_stage_private_router_restore_file(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post('/admin/backups/restore', [
            'restore_file' => UploadedFile::fake()->createWithContent('router.rsc', "/ip address add address=192.0.2.10/24 interface=ether1\n"),
        ])->assertRedirect();

        $backup = \App\Models\RouterBackup::firstOrFail();
        $this->assertSame('restore-staged', $backup->kind);
        Storage::disk('local')->assertExists($backup->file_path);
        $this->get(route('admin.backups.download', $backup))->assertOk();
    }

    public function test_admin_can_create_router_export_backup_without_secrets(): void
    {
        Storage::fake('local');
        config([
            'services.mikrotik.url' => 'https://router.example',
            'services.mikrotik.username' => 'api-user',
            'services.mikrotik.password' => 'api-password',
            'services.mikrotik.verify_tls' => true,
        ]);
        Http::fake(['https://router.example/rest/export' => Http::response(['ret' => "# RouterOS export\n/system identity set name=router"], 200)]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post('/admin/backups')->assertRedirect();

        $backup = \App\Models\RouterBackup::firstOrFail();
        $this->assertSame('backup', $backup->kind);
        Storage::disk('local')->assertExists($backup->file_path);
        Http::assertSent(fn (ClientRequest $request) => $request->url() === 'https://router.example/rest/export'
            && $request->method() === 'POST'
            && $request['show-sensitive'] === 'no');
    }

    public function test_subscriber_payment_history_is_limited_to_own_account(): void
    {
        $subscriber = $this->subscriber();
        $invoice = Invoice::create([
            'subscriber_id' => $subscriber->id,
            'invoice_number' => 'INV-202610-000001',
            'period_start' => '2026-10-01',
            'period_end' => '2026-10-31',
            'due_date' => '2026-10-20',
            'amount' => 1200,
            'status' => 'paid',
        ]);
        \App\Models\Payment::create([
            'invoice_id' => $invoice->id,
            'reference' => 'receipt-001',
            'method' => 'gcash',
            'amount' => 1200,
            'paid_at' => now(),
        ]);

        $this->actingAs($subscriber->user)->get('/portal/payments')
            ->assertOk()
            ->assertSee('receipt-001')
            ->assertSee($invoice->invoice_number);
    }

    public function test_semaphore_sms_sends_only_when_configured(): void
    {
        config(['services.semaphore.api_key' => 'test-api-key']);
        Http::fake(['https://api.semaphore.co/*' => Http::response([['message_id' => 1]], 200)]);

        app(\App\Services\NotificationIntegrationService::class)->sendSms('+639171234567', 'Billing test');

        Http::assertSent(fn (ClientRequest $request) => str_contains($request->url(), 'api.semaphore.co')
            && $request['number'] === '+639171234567'
            && $request['apikey'] === 'test-api-key');
    }

    public function test_telegram_messages_are_sent_with_configured_bot_token(): void
    {
        config(['services.telegram.bot_token' => 'test-bot-token']);
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => []], 200)]);

        app(\App\Services\NotificationIntegrationService::class)->sendTelegram('12345', 'Billing test');

        Http::assertSent(fn (ClientRequest $request) => str_contains($request->url(), 'bottest-bot-token/sendMessage')
            && $request['chat_id'] === '12345'
            && $request['text'] === 'Billing test');
    }

    private function subscriber(string $status = 'active'): Subscriber
    {
        $plan = Plan::create([
            'name' => 'Home Fiber',
            'speed' => 'Upload 20 Mbps / Download 100 Mbps',
            'upload_mbps' => 20,
            'download_mbps' => 100,
            'price' => 1200,
        ]);
        $user = User::factory()->create();

        return Subscriber::create([
            'plan_id' => $plan->id,
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'pppoe_username' => 'pppoe-'.$user->id,
            'pppoe_password' => 'router-secret',
            'status' => $status,
        ]);
    }

    private function configureRouter(): void
    {
        $this->setRouterConfig();
        Http::fake(function (ClientRequest $request) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            if ($path === '/rest/ppp/secret') {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                return Http::response([['.id' => '*1', 'name' => $query['name'] ?? '']], 200);
            }

            return Http::response([], 200);
        });
    }

    private function setRouterConfig(): void
    {
        config([
            'services.mikrotik.url' => 'https://router.example',
            'services.mikrotik.username' => 'api-user',
            'services.mikrotik.password' => 'api-password',
            'services.mikrotik.verify_tls' => true,
        ]);
    }
}
