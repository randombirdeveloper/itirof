<?php

declare(strict_types=1);

namespace App\Contracts;

use Psr\Http\Message\ResponseInterface;

interface RedirectGuardInterface
{
    public function validateTarget(string $target): string;

    public function redirect(string $target, int $status = 302): ResponseInterface;
}
