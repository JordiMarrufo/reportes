<?php

namespace App\Services;

use App\Contracts\BitelConnectionInterface;

class MockBitelConnection implements BitelConnectionInterface
{
    public function health(): array
    {
        return ['available' => true, 'status' => 'demo', 'simulated' => true];
    }

    public function status(): array
    {
        return ['available' => true, 'status' => 'demo', 'simulated' => true, 'message' => 'No se consultó el intermediario real.'];
    }

    public function testConnection(string $destinationId): array
    {
        return ['success' => false, 'status' => 'demo', 'destination_id' => $destinationId, 'simulated' => true, 'error' => 'DEMO_NO_BITEL_DATA'];
    }

    public function request(array $payload): array
    {
        return [
            'success' => false,
            'request_id' => $payload['request_id'] ?? null,
            'error' => 'DEMO_NO_BITEL_DATA',
            'simulated' => true,
            'message' => 'Modo demostración: no se consultó Bitel ni se generaron resultados reales.',
        ];
    }
}
