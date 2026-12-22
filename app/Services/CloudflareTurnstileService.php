<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class CloudflareTurnstileService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.turnstile.site_key')
            || (bool) config('services.turnstile.secret_key');
    }

    public function isConfigured(): bool
    {
        return (bool) config('services.turnstile.site_key')
            && (bool) config('services.turnstile.secret_key');
    }

    public function verify(?string $token, ?string $ipAddress = null): bool
    {
        $secret = config('services.turnstile.secret_key');

        if (! $this->isConfigured() || ! is_string($token) || $token === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ipAddress,
                ])
                ->throw();
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            return false;
        }

        return $response->json('success') === true;
    }
}
