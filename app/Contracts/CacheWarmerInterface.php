<?php

declare(strict_types=1);

namespace App\Contracts;

interface CacheWarmerInterface
{
    public function warmup(): array;

    public function clear(): void;
}

