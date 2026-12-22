<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\BillingService;
use App\Services\MikrotikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Client\RequestException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'subscriberCount' => Subscriber::count(),
            'activeCount' => Subscriber::where('status', 'active')->count(),
            'outstanding' => Invoice::whereIn('status', ['pending', 'overdue'])->sum('amount'),
            'recentInvoices' => Invoice::with('subscriber')->latest()->limit(8)->get(),
            'subscribers' => Subscriber::with('plan')->latest()->limit(8)->get(),
        ]);
    }

    public function subscribers(): View
    {
        return view('admin.subscribers', [
            'subscribers' => Subscriber::with('plan')->latest()->paginate(15),
            'plans' => Plan::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeSubscriber(Request $request, MikrotikService $mikrotik): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:1000'],
            'pon_port' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
            'plan_id' => ['required', 'exists:plans,id'],
            'pppoe_username' => ['required', 'string', 'max:255', 'unique:subscribers,pppoe_username'],
            'pppoe_password' => ['required', 'string', 'max:255'],
            'portal_password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $plan = Plan::findOrFail($data['plan_id']);
        $routerConfigured = $mikrotik->isConfigured();

        if ($routerConfigured) {
            try {
                $mikrotik->applyPlan(new Subscriber(['pppoe_username' => $data['pppoe_username']]), $plan);
            } catch (RequestException|RuntimeException $exception) {
                report($exception);

                return back()->withInput()->withErrors([
                    'pppoe_username' => 'Subscriber was not created because MikroTik speed provisioning failed. Verify the PPPoE secret, plan limits, router API access, and try again.',
                ]);
            }
        }

        DB::transaction(function () use ($data): void {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['portal_password']),
            ]);

            Subscriber::create([
                ...$data,
                'user_id' => $user->id,
                'status' => 'active',
            ]);
        });

        if ($routerConfigured) {
            return back()->with('success', 'Subscriber created. MikroTik speed profile applied; the PPPoE session was disconnected so the new limit takes effect on reconnect.');
        }

        return back()->with('success', 'Subscriber and customer portal account created.')
            ->with('warning', 'MikroTik speed was not applied because router API credentials are not configured.');
    }

    public function changeSubscriberPlan(Request $request, Subscriber $subscriber, MikrotikService $mikrotik): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
        ]);
        $plan = Plan::findOrFail($data['plan_id']);
        $routerConfigured = $mikrotik->isConfigured();

        if ($routerConfigured) {
            try {
                $mikrotik->applyPlan($subscriber, $plan);
            } catch (RequestException|RuntimeException $exception) {
                report($exception);

                return back()->withErrors([
                    'plan_id' => 'The plan was not changed because MikroTik speed provisioning failed. Verify the PPPoE secret, plan limits, router API access, and try again.',
                ]);
            }
        }

        $subscriber->update(['plan_id' => $plan->id]);

        if ($routerConfigured) {
            return back()->with('success', "Plan changed to {$plan->name}. MikroTik speed profile applied; the subscriber's session was disconnected so the new limit takes effect on reconnect.");
        }

        return back()->with('success', "Plan changed to {$plan->name}.")
            ->with('warning', 'MikroTik speed was not applied because router API credentials are not configured.');
    }

    public function plans(): View
    {
        return view('admin.plans', ['plans' => Plan::withCount('subscribers')->orderBy('name')->get()]);
    }

    public function storePlan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'upload_mbps' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'download_mbps' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
        ]);
        $data['speed'] = 'Upload '.$data['upload_mbps'].' Mbps / Download '.$data['download_mbps'].' Mbps';
        Plan::create($data);

        return back()->with('success', 'Plan created.');
    }

    public function invoices(): View
    {
        return view('admin.invoices', [
            'invoices' => Invoice::with('subscriber')->latest('due_date')->paginate(20),
        ]);
    }

    public function runBilling(BillingService $billing): RedirectResponse
    {
        $result = $billing->run();

        return back()->with('success', "Billing run completed: {$result['created']} invoices created, {$result['reminders']} reminders sent, {$result['suspended']} accounts suspended.");
    }

    public function recordPayment(Request $request, Invoice $invoice, BillingService $billing): RedirectResponse
    {
        $data = $request->validate([
            'reference' => ['nullable', 'string', 'max:255', Rule::unique('payments', 'reference')],
            'method' => ['required', Rule::in(['cash', 'bank', 'gcash', 'other'])],
        ]);

        $recorded = DB::transaction(function () use ($invoice, $data): bool {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($lockedInvoice->status === 'paid') {
                return false;
            }

            Payment::create([
                'invoice_id' => $lockedInvoice->id,
                'reference' => $data['reference'] ?: null,
                'method' => $data['method'],
                'amount' => $lockedInvoice->amount,
                'paid_at' => now(),
            ]);
            $lockedInvoice->update(['status' => 'paid']);
            return true;
        });

        $invoice->refresh();
        $billing->restoreSubscriberIfEligible($invoice->subscriber);
        $billing->sendPaymentConfirmation($invoice);

        if (! $recorded) {
            return back()->with('success', 'This invoice is already settled; account access has been checked.');
        }

        return back()->with('success', 'Payment recorded.');
    }

    public function suspend(Subscriber $subscriber, MikrotikService $mikrotik): RedirectResponse
    {
        $mikrotik->suspend($subscriber);
        $subscriber->update(['status' => 'suspended']);

        return back()->with('success', 'Subscriber suspended.');
    }

    public function reconnect(Subscriber $subscriber, MikrotikService $mikrotik): RedirectResponse
    {
        $hasOverdue = $subscriber->invoices()->whereIn('status', ['pending', 'overdue'])
            ->whereDate('due_date', '<', now()->toDateString())->exists();
        abort_if($hasOverdue, 422, 'Settle overdue invoices before reconnecting this subscriber.');

        $mikrotik->enable($subscriber);
        $subscriber->update(['status' => 'active']);

        return back()->with('success', 'Subscriber reconnected.');
    }
}
