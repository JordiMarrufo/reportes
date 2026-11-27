<?php

namespace App\Services;

use App\Models\SystemSetting;

class MsuiteSettings
{
    /** @var array<string, mixed>|null */
    private ?array $values = null;

    /** @return array<string, mixed> */
    public function adminValues(): array
    {
        $url = (string) $this->get('bridge_url', config('services.msuite.bridge_url', 'http://127.0.0.1:18080'));
        $parts = parse_url($url) ?: [];
        $host = $parts['host'] ?? '127.0.0.1';
        $host = str_contains($host, ':') && ! str_starts_with($host, '[') ? '['.$host.']' : $host;

        return [
            'connection_name' => $this->get('connection_name', config('services.msuite.connection_name', 'MSuite principal')),
            'container_name' => $this->get('container_name', config('services.msuite.container_name', 'msuite-agent')),
            'container_ip' => $this->get('container_ip', config('services.msuite.container_ip', '')),
            'bridge_host' => ($parts['scheme'] ?? 'http').'://'.$host,
            'bridge_port' => $parts['port'] ?? 18080,
            'bridge_token_configured' => filled($this->get('bridge_token', config('services.msuite.bridge_token', ''))),
            'bitel_base_url' => $this->get('bitel_base_url', config('services.bitel.base_url', 'http://10.121.4.7:9000/')),
            'connect_timeout' => (int) $this->get('connect_timeout', config('services.msuite.connect_timeout', 10)),
            'request_timeout' => (int) $this->get('request_timeout', config('services.msuite.request_timeout', 30)),
            'max_retries' => (int) $this->get('max_retries', config('services.msuite.max_retries', 2)),
            'monitor_interval' => (int) $this->get('monitor_interval', config('services.msuite.monitor_interval', 5)),
            'enabled' => $this->boolean($this->get('enabled', config('services.msuite.enabled', false))),
            'mode' => $this->get('mode', config('services.bitel.mode', 'mock')),
            'verify_ssl' => $this->boolean($this->get('verify_ssl', config('services.msuite.verify_ssl', true))),
        ];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->values ??= SystemSetting::query()->get(['key', 'value', 'encrypted'])
            ->mapWithKeys(fn (SystemSetting $setting): array => [$setting->key => $setting->value])
            ->all();

        return $this->values[$key] ?? $default;
    }

    /** @param array<string, scalar> $values */
    public function save(array $values): void
    {
        foreach ($values as $key => $value) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value, 'encrypted' => true],
            );
        }

        $this->values = null;
    }

    public function enabled(): bool
    {
        return $this->boolean($this->get('enabled', config('services.msuite.enabled', false)));
    }

    public function mode(): string
    {
        return (string) $this->get('mode', config('services.bitel.mode', 'mock'));
    }

    private function boolean(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOL);
    }
}
