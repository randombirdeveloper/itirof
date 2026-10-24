<?php

declare(strict_types=1);

namespace App\Contracts;

use Psr\Http\Message\ServerRequestInterface;

interface CsrfGuardInterface
{
    public function token(): string;

    public function rotateToken(): string;

    public function verifyRequest(ServerRequestInterface $request): void;
}
