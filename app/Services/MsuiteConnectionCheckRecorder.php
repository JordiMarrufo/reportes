<?php

namespace App\Services;

use App\Models\MsuiteConnectionCheck;

class MsuiteConnectionCheckRecorder
{
    public function __construct(private readonly MsuiteSettings $settings) {}

    /** @param array<string, mixed> $result */
    public function record(string $component, array $result): MsuiteConnectionCheck
    {
        $description = $result['error_description'] ?? null;
        $token = (string) $this->settings->get('bridge_token', '');
        if (filled($token) && is_string($description)) {
            $description = str_replace($token, '[redacted]', $description);
        }
        if (is_string($description)) {
            $description = mb_substr($description, 0, 1000);
        }

        return MsuiteConnectionCheck::query()->create([
            'component' => $component,
            'status' => $result['status'] ?? (! empty($result['success']) ? 'connected' : 'unknown'),
            'http_status' => $result['http_status'] ?? null,
            'bridge_http_status' => $result['bridge_http_status'] ?? null,
            'duration_ms' => $result['duration_ms'] ?? null,
            'attempts' => min(255, (int) ($result['attempts'] ?? 1)),
            'error_code' => $result['error'] ?? null,
            'error_description' => $description,
            'recommendation' => $this->recommendation($result['error'] ?? null),
            'details' => array_intersect_key($result, array_flip(['response', 'destination_id', 'available', 'success', 'simulated'])),
        ]);
    }

    private function recommendation(?string $error): ?string
    {
        return match ($error) {
            'BRIDGE_UNAVAILABLE' => 'Verifica que el intermediario local esté instalado y escuchando en la dirección configurada.',
            'MSUITE_DISCONNECTED' => 'Revisa el estado de conexión de MSuite en su consola administrativa.',
            'GATEWAY_UNAVAILABLE' => 'Comprueba el gateway desde el entorno autorizado de MSuite.',
            'BITEL_UNREACHABLE' => 'La ruta a Bitel no respondió; solicita al administrador revisar conectividad y permisos de red.',
            'CONNECTION_TIMEOUT' => 'La comprobación excedió el tiempo permitido. Revisa latencia y disponibilidad antes de aumentar el límite.',
            'DNS_ERROR' => 'Verifica la resolución DNS del destino desde el intermediario.',
            'TLS_ERROR' => 'Verifica el certificado y la cadena TLS del destino. No desactives la validación como solución.',
            'AUTHENTICATION_REQUIRED' => 'La sesión autorizada del sistema requiere atención; no se almacenan ni muestran credenciales aquí.',
            'ACCESS_DENIED' => 'Confirma que el sistema y la operación estén autorizados.',
            'INVALID_RESPONSE' => 'Revisa que la respuesta del intermediario cumpla el contrato REST documentado.',
            'UNKNOWN_ERROR' => 'No se puede determinar la causa con la información recibida; revisa los registros del intermediario.',
            default => null,
        };
    }
}
