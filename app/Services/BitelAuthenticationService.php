<?php

namespace App\Services;

class BitelAuthenticationService
{
    /**
     * Bitel authentication is not automated until an authorized protocol is documented.
     *
     * @return array{status: string, message: string}
     */
    public function status(): array
    {
        return ['status' => 'unknown', 'message' => 'No documented Bitel authentication flow is configured.'];
    }
}
