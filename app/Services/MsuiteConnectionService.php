<?php

namespace App\Services;

use App\Contracts\BitelConnectionInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MsuiteConnectionService implements BitelConnectionInterface
{
    public function health(): array
    {
        if (! config('services.msuite.enabled') || blank(config('services.msuite.bridge_url')) || blank(config('services.msuite.bridge_token'))) {
            return ['available' => false, 'status' => 'not_configured', 'error' => 'BRIDGE_UNAVAILABLE'];
        }

        try {
            $response = $this->client()->get('/api/v1/health');
            if (! $response->successful()) {
                return ['available' => false, 'status' => 'error', 'error' => 'BRIDGE_UNAVAILABLE'];
            }

            return ['available' => true, 'status' => 'connected', 'bridge' => $response->json()];
        } catch (ConnectionException) {
            return ['available' => false, 'status' => 'timeout', 'error' => 'BRIDGE_UNAVAILABLE'];
        }
    }

    public function request(array $payload): array
    {
        if (! config('services.msuite.enabled')) {
            throw new RuntimeException('MSuite connection is disabled.');
        }

        $validated = validator($payload, [
            'request_id' => ['required', 'uuid'],
            'destination_id' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'method' => ['required', 'in:GET,POST,PUT,PATCH,DELETE,HEAD'],
            'path' => ['required', 'string', 'max:2048', 'regex:/^\/(?!\/)[^\r\n]*$/'],
            'query' => ['sometimes', 'array'],
            'timeout' => ['sometimes', 'integer', 'min:1', 'max:'.(int) config('services.msuite.request_timeout', 30)],
        ])->validate();

        try {
            $response = $this->client()->post('/api/v1/request', $validated);
        } catch (ConnectionException) {
            return ['success' => false, 'request_id' => $validated['request_id'], 'error' => 'CONNECTION_TIMEOUT'];
        }

        if (! $response->successful() || ! is_array($response->json())) {
            $allowedErrors = ['BRIDGE_UNAVAILABLE', 'MSUITE_DISCONNECTED', 'GATEWAY_UNAVAILABLE', 'BITEL_UNREACHABLE', 'CONNECTION_TIMEOUT', 'TLS_ERROR', 'AUTHENTICATION_REQUIRED', 'ACCESS_DENIED', 'INVALID_RESPONSE', 'UNKNOWN_ERROR'];
            $error = $response->json('error');

            return [
                'success' => false,
                'request_id' => $validated['request_id'],
                'error' => in_array($error, $allowedErrors, true) ? $error : 'INVALID_RESPONSE',
            ];
        }

        return $response->json();
    }

    private function client(): PendingRequest
    {
        $url = rtrim((string) config('services.msuite.bridge_url'), '/');
        $parts = parse_url($url);
        if (! is_array($parts)
            || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || ! in_array(strtolower($parts['host'] ?? ''), ['127.0.0.1', 'localhost', '[::1]', '::1'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])) {
            throw new RuntimeException('Bridge URL must use a loopback host and cannot include credentials, query, or fragment.');
        }

        return Http::baseUrl($url)
            ->withToken((string) config('services.msuite.bridge_token'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('services.msuite.connect_timeout', 10))
            ->timeout((int) config('services.msuite.request_timeout', 30))
            ->withOptions(['verify' => (bool) config('services.msuite.verify_ssl', true), 'allow_redirects' => false]);
    }
}
