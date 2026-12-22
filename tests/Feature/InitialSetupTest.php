<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InitialSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_visitor_can_register_and_is_signed_in_as_the_initial_admin(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(route('setup'));

        $response = $this->post('/setup', [
            'name' => 'ISP Owner',
            'email' => 'owner@example.com',
            'password' => 'a-unique-secure-password',
            'password_confirmation' => 'a-unique-secure-password',
        ]);

        $admin = User::where('email', 'owner@example.com')->firstOrFail();
        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('a-unique-secure-password', $admin->password));
        $this->assertNotNull($admin->fresh()->created_at);
        $this->assertNotNull(\Illuminate\Support\Facades\DB::table('installation_states')->where('id', 1)->value('completed_at'));
    }

    public function test_registration_is_closed_after_the_first_account_is_created(): void
    {
        User::factory()->create(['is_admin' => true]);

        $this->get('/setup')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertDontSee('Create the administrator account');
    }

    public function test_setup_requires_a_valid_email_and_a_confirmed_long_password(): void
    {
        $this->from('/setup')->post('/setup', [
            'name' => 'ISP Owner',
            'email' => 'invalid',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ])->assertRedirect('/setup')->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_turnstile_is_optional_until_both_keys_are_configured(): void
    {
        config([
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
        ]);
        $user = User::factory()->create(['is_admin' => true]);

        $this->get('/login')->assertOk()->assertDontSee('cf-turnstile');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        Http::assertNothingSent();
    }

    public function test_login_requires_a_valid_cloudflare_turnstile_response_when_configured(): void
    {
        config([
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
        ]);
        $user = User::factory()->create(['is_admin' => true]);
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
        ]);

        $this->get('/login')->assertOk()->assertSee('cf-turnstile')->assertSee('test-site-key');
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'cf-turnstile-response' => 'valid-test-token',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/turnstile/v0/siteverify')
            && $request['secret'] === 'test-secret-key'
            && $request['response'] === 'valid-test-token');
    }

    public function test_login_rejects_invalid_turnstile_and_partial_configuration(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        config([
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
        ]);
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false]),
        ]);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'cf-turnstile-response' => 'invalid-test-token',
        ])->assertRedirect('/login')->assertSessionHasErrors('turnstile');
        $this->assertGuest();

        config(['services.turnstile.secret_key' => null]);
        $this->get('/login')->assertOk()->assertSee('partially configured');
        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/login')->assertSessionHasErrors('turnstile');
        $this->assertGuest();
    }
}
