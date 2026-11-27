<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateMsuiteSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('superadmin', 'admin') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'connection_name' => ['required', 'string', 'max:120'],
            'container_name' => ['required', 'string', 'max:120', 'regex:/^[a-zA-Z0-9_.-]+$/'],
            'container_ip' => ['nullable', 'ip'],
            'bridge_host' => ['required', 'url', 'max:255'],
            'bridge_port' => ['required', 'integer', 'between:1,65535'],
            'bridge_token' => ['nullable', 'string', 'max:1024'],
            'bitel_base_url' => ['required', 'url', 'max:2048'],
            'connect_timeout' => ['required', 'integer', 'between:1,30'],
            'request_timeout' => ['required', 'integer', 'between:1,120'],
            'max_retries' => ['required', 'integer', 'between:0,5'],
            'monitor_interval' => ['required', 'integer', 'between:5,1440'],
            'enabled' => ['required', 'boolean'],
            'mode' => ['required', 'in:mock,real'],
            'verify_ssl' => ['required', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $bridge = parse_url((string) $this->input('bridge_host'));
            $loopback = is_array($bridge)
                && in_array(strtolower($bridge['host'] ?? ''), ['127.0.0.1', 'localhost', '::1'], true)
                && in_array($bridge['scheme'] ?? null, ['http', 'https'], true)
                && ! array_intersect(['user', 'pass', 'port', 'query', 'fragment'], array_keys($bridge))
                && in_array($bridge['path'] ?? '', ['', '/'], true);

            if (! $loopback) {
                $validator->errors()->add('bridge_host', 'El intermediario debe usar un host local (loopback), sin credenciales ni ruta.');
            }

            $bitel = parse_url((string) $this->input('bitel_base_url'));
            $allowedHosts = config('services.bitel.allowed_hosts', []);
            $host = strtolower($bitel['host'] ?? '');
            $port = $bitel['port'] ?? (($bitel['scheme'] ?? null) === 'https' ? 443 : 80);
            $allowedPorts = config('services.bitel.allowed_ports', [])[$host] ?? [];
            $authorized = is_array($bitel)
                && in_array($host, $allowedHosts, true)
                && in_array((int) $port, $allowedPorts, true)
                && in_array($bitel['scheme'] ?? null, ['http', 'https'], true)
                && ! array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($bitel));

            if (! $authorized) {
                $validator->errors()->add('bitel_base_url', 'Usa únicamente un host Bitel configurado como autorizado.');
            }
        }];
    }
}
