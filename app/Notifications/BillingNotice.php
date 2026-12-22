<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BillingNotice extends Notification
{
    use Queueable;

    public function __construct(
        public Invoice $invoice,
        public string $subject,
        public string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? ['mail'] : ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject)
            ->greeting('Hello '.$this->invoice->subscriber->name.',')
            ->line($this->message)
            ->line('Invoice '.$this->invoice->invoice_number.' — '.config('billing.currency').' '.number_format((float) $this->invoice->amount, 2))
            ->line('Due date: '.$this->invoice->due_date->format('M j, Y'))
            ->action('View invoice', route('portal.dashboard'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'subject' => $this->subject,
            'message' => $this->message,
        ];
    }
}
