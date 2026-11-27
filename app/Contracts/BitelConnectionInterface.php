<?php

namespace App\Contracts;

interface BitelConnectionInterface
{
    /** @return array<string, mixed> */
    public function health(): array;

    /** @return array<string, mixed> */
    public function status(): array;

    /** @return array<string, mixed> */
    public function testConnection(string $destinationId): array;

    /** @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function request(array $payload): array;
}
