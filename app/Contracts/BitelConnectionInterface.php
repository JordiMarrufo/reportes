<?php

namespace App\Contracts;

interface BitelConnectionInterface
{
    /** @return array<string, mixed> */
    public function health(): array;

    /** @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function request(array $payload): array;
}
