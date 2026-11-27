<?php

namespace App\Services;

use App\Contracts\BitelConnectionInterface;

class BitelConnectionManager
{
    public function __construct(private readonly MsuiteSettings $settings) {}

    public function connection(): BitelConnectionInterface
    {
        return $this->settings->mode() === 'real' && $this->settings->enabled()
            ? app(MsuiteConnectionService::class)
            : app(MockBitelConnection::class);
    }
}
