<?php

namespace App\Services;

use App\Contracts\BitelConnectionInterface;

class BitelConnectionManager
{
    public function connection(): BitelConnectionInterface
    {
        return config('services.bitel.mode') === 'real'
            ? app(MsuiteConnectionService::class)
            : app(MockBitelConnection::class);
    }
}
