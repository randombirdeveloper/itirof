<?php

declare(strict_types=1);

namespace App\Contracts;

interface RateLimiterInterface
{
    public function hit(string $bucket, ?int $maxAttempts = null, int $windowSeconds = 60): int;

    public function remaining(string $bucket, ?int $maxAttempts = null): int;

    public function clear(string $bucket): void;
}
