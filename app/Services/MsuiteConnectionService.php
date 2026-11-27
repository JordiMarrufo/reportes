<?php

namespace App\Services;

use App\Contracts\BitelConnectionInterface;
use App\Models\BitelSystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MsuiteConnectionService implements BitelConnectionInterface
{
    public function __construct(private readonly MsuiteSettings $settings) {}

    public function health(): array
    {
        return $this->probe('GET', '/api/v1/health', [], true);
    }

    public function status(): array
    {
        return $this->probe('GET', '/api/v1/status', [], true);
    }

    public function testConnection(string $destinationId): array
    {
        validator(['destination_id' => $destinationId], [
            'destination_id' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
        ])->validate();

        $allowed = BitelSystem::query()->where('code', $destinationId)->where('active', true)->exists();
        if (! $allowed) {
            return ['success' => false, 'destination_id' => $destinationId, 'error' => 'ACCESS_DENIED'];
        }

        return $this->probe('POST', '/api/v1/test-connection', ['destination_id' => $destinationId], true);
    }

    public function request(array $payload): array
    {
        if (! $this->settings->enabled()) {
            throw new RuntimeException('MSuite connection is disabled.');
        }

        $validated = validator($payload, [
            'request_id' => ['required', 'uuid'],
            'destination_id' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'method' => ['required', 'in:GET,POST,PUT,PATCH,DELETE,HEAD'],
            'path' => ['required', 'string', 'max:2048', 'regex:/^\/(?!\/)[^\r\n]*$/'],
            'query' => ['sometimes', 'array'],
            'timeout' => ['sometimes', 'integer', 'min:1', 'max:'.(int) $this->settings->get('request_timeout', config('services.msuite.request_timeout', 30))],
        ])->validate();

        $response = $this->probe('POST', '/api/v1/request', $validated);
        if (isset($response['error'])) {
            $response['success'] = false;
            $response['request_id'] = $validated['request_id'];
        }

        return $response;
    }

    /** @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function probe(string $method, string $path, array $payload = [], bool $retryable = false): array
    {
        if (! $this->settings->enabled() || blank($this->settings->get('bridge_token', config('services.msuite.bridge_token')))) {
            return ['available' => false, 'status' => 'not_configured', 'error' => 'BRIDGE_UNAVAILABLE', 'component' => 'bridge', 'attempts' => 0];
        }

        $started = microtime(true);
        $maxAttempts = $retryable ? min(6, (int) $this->settings->get('max_retries', config('services.msuite.max_retries', 2)) + 1) : 1;
        $attempts = 0;
        do {
            $attempts++;
            try {
                $request = $this->client();
                $response = $method === 'GET' ? $request->get($path) : $request->post($path, $payload);
                break;
            } catch (ConnectionException $exception) {
                $error = $this->connectionError($exception);
                if ($attempts >= $maxAttempts) {
                    return [
                        'available' => false,
                        'status' => $error === 'CONNECTION_TIMEOUT' ? 'timeout' : 'error',
                        'error' => $error,
                        'error_description' => $exception->getMessage(),
                        'component' => 'bridge',
                        'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                        'attempts' => $attempts,
                    ];
                }

                usleep(150_000);
            }
        } while ($attempts < $maxAttempts);

        if (! isset($response)) {
            return ['available' => false, 'status' => 'error', 'error' => 'UNKNOWN_ERROR', 'component' => 'bridge', 'attempts' => $attempts];
        }

        $body = $response->json();
        if (! is_array($body)) {
            return ['available' => false, 'status' => 'error', 'error' => 'INVALID_RESPONSE', 'component' => 'bridge', 'http_status' => $response->status(), 'duration_ms' => (int) round((microtime(true) - $started) * 1000), 'attempts' => 1];
        }

        $operationFailed = ! $response->successful() || (($path === '/api/v1/test-connection' || $path === '/api/v1/request') && ($body['success'] ?? true) === false);
        $error = $operationFailed ? $this->allowedError($body['error'] ?? null, $response->status()) : null;
        $targetHttpStatus = $path === '/api/v1/test-connection' && is_numeric($body['status_code'] ?? null)
            ? (int) $body['status_code']
            : null;

        return [
            ...$body,
            'available' => $response->successful(),
            'status' => ! $operationFailed ? 'connected' : ($error === 'CONNECTION_TIMEOUT' ? 'timeout' : 'error'),
            'error' => $error,
            'component' => 'bridge',
            'response' => $method === 'POST' && $path === '/api/v1/test-connection'
                ? array_intersect_key($body, array_flip(['success', 'status', 'status_code', 'duration_ms', 'error']))
                : $this->safeStatusResponse($body),
            'http_status' => $targetHttpStatus ?? $response->status(),
            'bridge_http_status' => $response->status(),
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'attempts' => $attempts,
        ];
    }

    private function connectionError(ConnectionException $exception): string
    {
        $message = strtolower($exception->getMessage());

        if (str_contains($message, 'ssl') || str_contains($message, 'certificate')) {
            return 'TLS_ERROR';
        }
        if (str_contains($message, 'resolve') || str_contains($message, 'dns')) {
            return 'DNS_ERROR';
        }
        if (str_contains($message, 'timed out') || str_contains($message, 'timeout')) {
            return 'CONNECTION_TIMEOUT';
        }

        return 'BRIDGE_UNAVAILABLE';
    }

    /** @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function safeStatusResponse(array $body): array
    {
        $statuses = ['connected', 'disconnected', 'authenticated', 'required', 'error', 'timeout', 'unknown', 'not_configured'];
        $allowed = ['bridge', 'container', 'msuite', 'authentication', 'gateway', 'bitel', 'portal', 'components'];
        $result = [];

        foreach ($allowed as $key) {
            $value = $body[$key] ?? null;
            if (is_string($value) && in_array(strtolower($value), $statuses, true)) {
                $result[$key] = strtolower($value);
            } elseif (is_bool($value)) {
                $result[$key] = $value;
            } elseif (is_array($value)) {
                $componentStates = [];
                foreach ($value as $component => $state) {
                    if (in_array($component, $allowed, true) && is_bool($state)) {
                        $componentStates[$component] = $state;
                    } elseif (in_array($component, $allowed, true) && is_string($state) && in_array(strtolower($state), $statuses, true)) {
                        $componentStates[$component] = strtolower($state);
                    }
                }
                $result[$key] = $componentStates;
            }
        }

        if (isset($body['status']) && is_string($body['status']) && in_array(strtolower($body['status']), $statuses, true)) {
            $result['status'] = strtolower($body['status']);
        }

        return $result;
    }

    private function allowedError(mixed $error, int $httpStatus): string
    {
        if ($httpStatus === 401) {
            return 'AUTHENTICATION_REQUIRED';
        }
        if ($httpStatus === 403) {
            return 'ACCESS_DENIED';
        }

        $allowedErrors = ['BRIDGE_UNAVAILABLE', 'MSUITE_DISCONNECTED', 'GATEWAY_UNAVAILABLE', 'BITEL_UNREACHABLE', 'CONNECTION_TIMEOUT', 'DNS_ERROR', 'TLS_ERROR', 'AUTHENTICATION_REQUIRED', 'ACCESS_DENIED', 'INVALID_RESPONSE', 'UNKNOWN_ERROR'];

        return in_array($error, $allowedErrors, true) ? $error : 'UNKNOWN_ERROR';
    }

    private function client(): PendingRequest
    {
        $url = rtrim((string) $this->settings->get('bridge_url', config('services.msuite.bridge_url')), '/');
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
            ->withToken((string) $this->settings->get('bridge_token', config('services.msuite.bridge_token')))
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) $this->settings->get('connect_timeout', config('services.msuite.connect_timeout', 10)))
            ->timeout((int) $this->settings->get('request_timeout', config('services.msuite.request_timeout', 30)))
            ->withOptions(['verify' => filter_var($this->settings->get('verify_ssl', config('services.msuite.verify_ssl', true)), FILTER_VALIDATE_BOOL), 'allow_redirects' => false]);
    }
}
