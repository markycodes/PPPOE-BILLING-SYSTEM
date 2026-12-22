<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Services\BillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PayMongoController extends Controller
{
    public function checkout(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->subscriber->user_id === $request->user()->id, 403);
        abort_if($invoice->status === 'paid', 422, 'This invoice is already paid.');

        $secret = config('services.paymongo.secret_key');
        if (! $secret) {
            return back()->withErrors(['payment' => 'Online payments are not configured yet. Contact your ISP.']);
        }

        if (! $invoice->paymongo_session_id) {
            $response = Http::withBasicAuth($secret, '')
                ->acceptJson()
                ->post('https://api.paymongo.com/v1/checkout_sessions', [
                    'data' => [
                        'attributes' => [
                            'billing' => [
                                'name' => $invoice->subscriber->name,
                                'email' => $invoice->subscriber->email,
                                'phone' => $invoice->subscriber->phone,
                            ],
                            'cancel_url' => route('portal.dashboard'),
                            'success_url' => route('portal.dashboard'),
                            'description' => "Invoice {$invoice->invoice_number}",
                            'line_items' => [[
                                'currency' => config('billing.currency'),
                                'amount' => (int) round((float) $invoice->amount * 100),
                                'name' => $invoice->invoice_number,
                                'quantity' => 1,
                            ]],
                            'payment_method_types' => config('services.paymongo.payment_methods'),
                            'reference_number' => $invoice->invoice_number,
                            'metadata' => ['invoice_id' => (string) $invoice->id],
                        ],
                    ],
                ])
                ->throw()
                ->json('data.attributes');

            abort_unless(isset($response['id'], $response['checkout_url']), 502, 'PayMongo did not return a checkout URL.');
            $invoice->update([
                'paymongo_session_id' => $response['id'],
                'checkout_url' => $response['checkout_url'],
            ]);
        }

        return redirect()->away($invoice->checkout_url);
    }

    public function webhook(Request $request, BillingService $billing): JsonResponse
    {
        $signature = $request->header('Paymongo-Signature');
        $webhookSecret = config('services.paymongo.webhook_secret');
        abort_unless($signature && $webhookSecret, 401, 'Missing webhook signature configuration.');

        $parts = collect(explode(',', $signature))->mapWithKeys(function (string $part): array {
            $values = explode('=', trim($part), 2);
            return count($values) === 2 ? [$values[0] => $values[1]] : [];
        });
        $timestamp = $parts->get('t');
        $receivedSignature = $parts->get(app()->environment('production') ? 'li' : 'te');
        abort_unless($timestamp && $receivedSignature, 401, 'Invalid webhook signature header.');

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $webhookSecret);
        abort_unless(hash_equals($expected, $receivedSignature), 401, 'Invalid webhook signature.');

        $event = $request->json()->all();
        $attributes = data_get($event, 'data.attributes');
        if (data_get($attributes, 'type') !== 'checkout_session.payment.paid') {
            return response()->json(['received' => true]);
        }

        $eventData = data_get($attributes, 'data.attributes');
        $invoiceId = data_get($eventData, 'metadata.invoice_id');
        $sessionId = data_get($attributes, 'data.id');
        $invoice = $invoiceId
            ? Invoice::find($invoiceId)
            : Invoice::where('paymongo_session_id', $sessionId)->first();

        abort_unless($invoice, 404, 'Invoice for payment was not found.');
        abort_unless(
            $invoice->paymongo_session_id && $sessionId && hash_equals($invoice->paymongo_session_id, $sessionId),
            422,
            'Payment checkout session does not match the invoice.',
        );
        $paidAmount = data_get($eventData, 'amount');
        abort_if(
            $paidAmount !== null && (int) $paidAmount !== (int) round((float) $invoice->amount * 100),
            422,
            'Payment amount does not match the invoice.',
        );

        DB::transaction(function () use ($invoice, $eventData, $sessionId): void {
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($locked->status === 'paid') {
                return;
            }

            Payment::firstOrCreate(
                ['reference' => data_get($eventData, 'id') ?: $sessionId ?: (string) Str::uuid()],
                [
                    'invoice_id' => $locked->id,
                    'method' => 'paymongo',
                    'amount' => $locked->amount,
                    'paid_at' => now(),
                ],
            );
            $locked->update(['status' => 'paid']);
        });

        $invoice->refresh();
        $billing->restoreSubscriberIfEligible($invoice->subscriber);
        $billing->sendPaymentConfirmation($invoice);

        return response()->json(['received' => true]);
    }
}
