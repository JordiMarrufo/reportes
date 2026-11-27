<?php

namespace App\Services;

use App\Contracts\BitelConnectionInterface;

class BitelHttpClient
{
    public function __construct(private readonly BitelConnectionInterface $connection) {}

    /** @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function request(array $payload): array
    {
        return $this->connection->request($payload);
    }
}
