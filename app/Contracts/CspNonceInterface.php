<?php

declare(strict_types=1);

namespace App\Contracts;

interface CspNonceInterface
{
    public function get(): string;

    public function set(string $nonce): void;

    public function reset(): void;
}

