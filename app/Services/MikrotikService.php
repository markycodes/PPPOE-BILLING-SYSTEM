<?php

namespace App\Services;

use App\Models\Subscriber;
use App\Models\Plan;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MikrotikService
{
    public function isConfigured(): bool
    {
        return (bool) $this->baseUrl()
            && (bool) config('services.mikrotik.username')
            && (bool) config('services.mikrotik.password');
    }

    public function applyPlan(Subscriber $subscriber, Plan $plan): void
    {
        if ($plan->upload_mbps === null || $plan->download_mbps === null) {
            throw new RuntimeException("Plan {$plan->name} does not have upload and download speed limits configured.");
        }

        $profileName = "netbill-plan-{$plan->id}";
        $rateLimit = $this->formatRate($plan->upload_mbps).'/'.$this->formatRate($plan->download_mbps);
        $secret = $this->findSecret($subscriber);
        $profiles = $this->request('get', '/ppp/profile', query: ['name' => $profileName]);
        $profile = collect($profiles)->firstWhere('name', $profileName);

        if (is_array($profile) && ! empty($profile['.id'])) {
            $this->request('patch', '/ppp/profile/'.rawurlencode($profile['.id']), ['rate-limit' => $rateLimit]);
        } else {
            $this->request('post', '/ppp/profile', [
                'name' => $profileName,
                'rate-limit' => $rateLimit,
            ]);
        }

        $this->request('patch', '/ppp/secret/'.rawurlencode($secret['.id']), ['profile' => $profileName]);
        $this->disconnect($subscriber);
    }

    public function suspend(Subscriber $subscriber): void
    {
        $secret = $this->findSecret($subscriber);
        $this->request('patch', '/ppp/secret/'.rawurlencode($secret['.id']), ['disabled' => 'yes']);
        $this->disconnect($subscriber);
    }

    public function enable(Subscriber $subscriber): void
    {
        $secret = $this->findSecret($subscriber);
        $this->request('patch', '/ppp/secret/'.rawurlencode($secret['.id']), ['disabled' => 'no']);
        $this->disconnect($subscriber);
    }

    public function exportConfiguration(): string
    {
        $response = $this->httpRequest()->post($this->baseUrl().'/rest/export', [
            'show-sensitive' => 'no',
        ])->throw();
        $payload = $response->json();
        $export = is_string($payload) ? $payload
            : (data_get($payload, 'ret') ?? data_get($payload, '0.ret') ?? $response->body());

        if (! is_string($export) || trim($export) === '') {
            throw new RuntimeException('MikroTik returned an empty configuration export.');
        }

        return $export;
    }

    private function findSecret(Subscriber $subscriber): array
    {
        $secrets = $this->request('get', '/ppp/secret', query: ['name' => $subscriber->pppoe_username]);
        $secret = collect($secrets)->firstWhere('name', $subscriber->pppoe_username);

        if (! is_array($secret) || empty($secret['.id'])) {
            throw new RuntimeException("PPPoE account {$subscriber->pppoe_username} was not found on the configured MikroTik router.");
        }

        return $secret;
    }

    private function disconnect(Subscriber $subscriber): void
    {
        $sessions = $this->request('get', '/ppp/active', query: ['name' => $subscriber->pppoe_username]);
        foreach ($sessions as $session) {
            if (! empty($session['.id'])) {
                $this->request('delete', '/ppp/active/'.rawurlencode($session['.id']));
            }
        }
    }

    private function request(string $method, string $path, array $data = [], array $query = []): array
    {
        $request = $this->httpRequest();
        $baseUrl = $this->baseUrl();

        $response = match ($method) {
            'get' => $request->get($baseUrl.'/rest'.$path, $query),
            'post' => $request->post($baseUrl.'/rest'.$path, $data),
            'patch' => $request->patch($baseUrl.'/rest'.$path, $data),
            'delete' => $request->delete($baseUrl.'/rest'.$path),
            default => throw new RuntimeException("Unsupported MikroTik REST method: {$method}"),
        };

        $response->throw();
        $result = $response->json();

        return is_array($result) ? $result : [];
    }

    private function formatRate(string|float $megabits): string
    {
        $rate = rtrim(rtrim(number_format((float) $megabits, 2, '.', ''), '0'), '.');

        return $rate.'M';
    }

    private function httpRequest(): \Illuminate\Http\Client\PendingRequest
    {
        $username = config('services.mikrotik.username');
        $password = config('services.mikrotik.password');

        if (! $this->baseUrl() || ! $username || ! $password) {
            throw new RuntimeException('MikroTik RouterOS REST API is not configured. Set MIKROTIK_URL, MIKROTIK_USERNAME, and MIKROTIK_PASSWORD.');
        }

        return Http::withBasicAuth($username, $password)
            ->acceptJson()
            ->timeout(15)
            ->withOptions(['verify' => (bool) config('services.mikrotik.verify_tls', true)]);
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.mikrotik.url'), '/');
    }
}
