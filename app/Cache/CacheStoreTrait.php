<?php

declare(strict_types=1);

namespace App\Cache;

use App\Enums\CacheKey;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\CacheException;
use DateInterval;
use DateTimeImmutable;

trait CacheStoreTrait
{
    private string $host = 'localhost';
    private Locale $locale = Locale::EN;

    public function setContext(string $host, Locale $locale): void
    {
        $trimmed = strtolower(trim($host));
        $this->host = $trimmed !== '' ? $trimmed : 'localhost';
        $this->locale = $locale;
    }

    public function setScoped(CacheKey $prefix, string $identifier, mixed $value, ?int $ttlSeconds = null): bool
    {
        return $this->set($prefix->build($identifier, $this->host, $this->locale), $value, $ttlSeconds);
    }

    public function getScoped(CacheKey $prefix, string $identifier, mixed $default = null): mixed
    {
        return $this->get($prefix->build($identifier, $this->host, $this->locale), $default);
    }

    public function deleteScoped(CacheKey $prefix, string $identifier): bool
    {
        return $this->delete($prefix->build($identifier, $this->host, $this->locale));
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $results = [];
        foreach ($keys as $key) {
            $results[$key] = $this->get($key, $default);
        }

        return $results;
    }

    public function setMultiple(iterable $values, null|int|DateInterval $ttl = null): bool
    {
        foreach ($values as $key => $value) {
            is_string($key) && $this->set($key, $value, $ttl);
        }

        return true;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        foreach ($keys as $key) {
            $this->delete($key);
        }

        return true;
    }

    private function assertValidKey(string $key): void
    {
        ($key === '' || preg_match('/[{}()\/\\\\@:]/', $key) === 1) && throw new CacheException(LangKey::ERROR_CACHE_INVALID_KEY);
    }

    private function normalizeTtl(null|int|DateInterval $ttl): ?int
    {
        return ($ttl === null || is_int($ttl))
            ? $ttl
            : (new DateTimeImmutable())->add($ttl)->getTimestamp() - (new DateTimeImmutable())->getTimestamp();
    }
}
