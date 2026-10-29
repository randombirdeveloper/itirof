<?php

declare(strict_types=1);

namespace App\Security;

use App\Contracts\CspNonceInterface;

final class CspNonce implements CspNonceInterface
{
    private ?string $nonce = null;

    public function get(): string
    {
        if ($this->nonce === null || $this->nonce === '') {
            $this->nonce = bin2hex(random_bytes(16));
        }

        return $this->nonce;
    }

    public function set(string $nonce): void
    {
        $this->nonce = $nonce;
    }

    public function reset(): void
    {
        $this->nonce = null;
    }
}

