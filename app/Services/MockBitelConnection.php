<?php

namespace App\Services;

use App\Contracts\BitelConnectionInterface;

class MockBitelConnection implements BitelConnectionInterface
{
    public function health(): array
    {
        return ['available' => true, 'status' => 'demo', 'simulated' => true];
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
