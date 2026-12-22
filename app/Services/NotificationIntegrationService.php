<?php

namespace App\Services;

use App\Models\Subscriber;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NotificationIntegrationService
{
    public function sendSms(string $phone, string $message): void
    {
        $apiKey = config('services.semaphore.api_key');
        if (! $apiKey) {
            throw new RuntimeException('Semaphore is not configured. Set SEMAPHORE_API_KEY.');
        }

        Http::asForm()->timeout(15)->post(config('services.semaphore.url'), array_filter([
            'apikey' => $apiKey,
            'number' => $phone,
            'message' => $message,
            'sendername' => config('services.semaphore.sender_name'),
        ]))->throw();
    }

    public function sendTelegram(string $chatId, string $message): void
    {
        $token = config('services.telegram.bot_token');
        if (! $token) {
            throw new RuntimeException('Telegram is not configured. Set TELEGRAM_BOT_TOKEN.');
        }

        $response = Http::timeout(15)
            ->post('https://api.telegram.org/bot'.$token.'/sendMessage', [
                'chat_id' => $chatId,
                'text' => $message,
            ])
            ->throw();

        if ($response->json('ok') !== true) {
            throw new RuntimeException('Telegram rejected the message: '.(string) $response->json('description', 'unknown error'));
        }
    }

    public function sendToSubscriber(Subscriber $subscriber, string $message): void
    {
        if (config('services.semaphore.api_key') && $subscriber->phone) {
            $this->sendSms($subscriber->phone, $message);
        }

        if (config('services.telegram.bot_token') && $subscriber->telegram_chat_id) {
            $this->sendTelegram($subscriber->telegram_chat_id, $message);
        }
    }
}
