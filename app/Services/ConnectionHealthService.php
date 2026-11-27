<?php

namespace App\Services;

use App\Contracts\BitelConnectionInterface;

class ConnectionHealthService
{
    public function __construct(private readonly BitelConnectionInterface $connection) {}

    /** @return array<string, mixed> */
    public function check(): array
    {
        return $this->connection->health();
    }
}
