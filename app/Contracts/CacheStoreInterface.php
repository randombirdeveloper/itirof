<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\CacheKey;
use Psr\SimpleCache\CacheInterface;

interface CacheStoreInterface extends CacheInterface
{
    public function setScoped(CacheKey $prefix, string $identifier, mixed $value, ?int $ttlSeconds = null): bool;

    public function getScoped(CacheKey $prefix, string $identifier, mixed $default = null): mixed;

    public function deleteScoped(CacheKey $prefix, string $identifier): bool;

    public function incrementScoped(CacheKey $prefix, string $identifier, int $ttlSeconds = 60): int;

    public function deleteByPrefix(string $prefix): int;

    public function setContext(string $host, \App\Enums\Locale $locale): void;
}
