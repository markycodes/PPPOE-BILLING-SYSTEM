<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Subscriber;
use App\Notifications\BillingNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

class BillingService
{
    public function __construct(
        private readonly MikrotikService $mikrotik,
        private readonly NotificationIntegrationService $integrations,
    ) {}

    public function run(): array
    {
        $counts = ['created' => 0, 'reminders' => 0, 'suspended' => 0];
        $today = today();
        $periodStart = $today->copy()->startOfMonth();
        $periodEnd = $today->copy()->endOfMonth();
        $dueDate = $periodStart->copy()->addDays((int) config('billing.due_days', 7));
        if ($dueDate->lt($today)) {
            $dueDate = $today->copy()->addDays((int) config('billing.due_days', 7));
        }

        Subscriber::with('plan')->whereIn('status', ['active', 'suspended'])->chunkById(100, function ($subscribers) use (&$counts, $periodStart, $periodEnd, $dueDate, $today): void {
            foreach ($subscribers as $subscriber) {
                $invoice = Invoice::firstOrCreate(
                    ['subscriber_id' => $subscriber->id, 'period_start' => $periodStart],
                    [
                        'invoice_number' => 'INV-'.$periodStart->format('Ym').'-'.str_pad((string) $subscriber->id, 6, '0', STR_PAD_LEFT),
                        'period_end' => $periodEnd,
                        'due_date' => $dueDate,
                        'amount' => $subscriber->plan->price,
                        'status' => 'pending',
                    ],
                );

                if ($invoice->wasRecentlyCreated) {
                    $counts['created']++;
                    $this->notifyOnce($invoice, 'issued', 'New invoice available', 'Your monthly internet service invoice is ready.');
                }

                foreach ($this->remindersFor($invoice, $today) as [$kind, $subject, $message]) {
                    if ($this->notifyOnce($invoice, $kind, $subject, $message)) {
                        $counts['reminders']++;
                    }
                }

                if ($invoice->status !== 'paid' && $invoice->due_date->lt($today)) {
                    $invoice->update(['status' => 'overdue']);
                    $suspendAfter = $invoice->due_date->copy()->addDays((int) config('billing.suspension_grace_days', 3));
                    if ($today->gt($suspendAfter) && $subscriber->status === 'active') {
                        $this->mikrotik->suspend($subscriber);
                        $subscriber->update(['status' => 'suspended']);
                        $this->notifyOnce($invoice, 'suspended', 'Internet service suspended', 'Your service was suspended because an invoice remains unpaid. Pay the overdue balance to restore service.');
                        $counts['suspended']++;
                    }
                }
            }
        });

        return $counts;
    }

    public function restoreSubscriberIfEligible(Subscriber $subscriber): bool
    {
        if ($subscriber->status !== 'suspended') {
            return false;
        }

        $hasOverdue = $subscriber->invoices()->whereIn('status', ['pending', 'overdue'])
            ->whereDate('due_date', '<', today())->exists();
        if ($hasOverdue) {
            return false;
        }

        $this->mikrotik->enable($subscriber);
        $subscriber->update(['status' => 'active']);

        return true;
    }

    public function sendPaymentConfirmation(Invoice $invoice): void
    {
        $this->notifyOnce($invoice, 'paid', 'Payment received', 'We received payment for your internet service invoice. Thank you.');
    }

    private function remindersFor(Invoice $invoice, $today): array
    {
        if ($invoice->status === 'paid') {
            return [];
        }

        $reminders = [];
        if ($today->equalTo($invoice->due_date->copy()->subDays((int) config('billing.reminder_days', 3)))) {
            $reminders[] = ['before_due', 'Invoice due soon', 'A reminder that your internet service invoice is due soon.'];
        }
        if ($today->equalTo($invoice->due_date)) {
            $reminders[] = ['due', 'Invoice due today', 'Your internet service invoice is due today.'];
        }
        if ($today->gt($invoice->due_date)) {
            $reminders[] = ['overdue', 'Invoice overdue', 'Your internet service invoice is overdue. Please pay to avoid service suspension.'];
        }

        return $reminders;
    }

    private function notifyOnce(Invoice $invoice, string $kind, string $subject, string $message): bool
    {
        $created = DB::table('invoice_reminders')->insertOrIgnore([
            'invoice_id' => $invoice->id,
            'kind' => $kind,
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (! $created) {
            return false;
        }

        try {
            $subscriber = $invoice->subscriber;
            $notice = new BillingNotice($invoice, $subject, $message);
            if ($subscriber->user) {
                $subscriber->user->notify($notice);
            } else {
                Notification::route('mail', $subscriber->email)->notify($notice);
            }
            $this->integrations->sendToSubscriber(
                $subscriber,
                "{$subject}: {$message} Invoice {$invoice->invoice_number}, ".config('billing.currency').' '.number_format((float) $invoice->amount, 2).'.',
            );
        } catch (Throwable $exception) {
            DB::table('invoice_reminders')->where('invoice_id', $invoice->id)->where('kind', $kind)->delete();
            throw $exception;
        }

        return true;
    }
}
