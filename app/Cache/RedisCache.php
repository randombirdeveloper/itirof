<?php

declare(strict_types=1);

namespace App\Cache;

use App\Contracts\CacheStoreInterface;
use App\Enums\CacheKey;
use App\Enums\Locale;
use DateInterval;
use DateTimeImmutable;
use Psr\SimpleCache\InvalidArgumentException;

final class RedisCache implements CacheStoreInterface
{
    private array $store = [];
    private array $expiresAt = [];
    private string $host = 'localhost';
    private Locale $locale = Locale::EN;

    public function setContext(string $host, Locale $locale): void
    {
        $this->host = strtolower(trim($host)) !== '' ? strtolower(trim($host)) : 'localhost';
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

    public function incrementScoped(CacheKey $prefix, string $identifier, int $ttlSeconds = 60): int
    {
        $key = $prefix->build($identifier, $this->host, $this->locale);
        $current = $this->get($key, 0);
        $next = (is_numeric($current) ? (int) $current : 0) + 1;
        $this->set($key, $next, $ttlSeconds);

        return $next;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->assertValidKey($key);
        if (isset($this->expiresAt[$key]) && is_int($this->expiresAt[$key]) && time() >= $this->expiresAt[$key]) {
            unset($this->store[$key], $this->expiresAt[$key]);

            return $default;
        }

        return array_key_exists($key, $this->store) ? $this->store[$key] : $default;
    }

    public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
    {
        $this->assertValidKey($key);
        $seconds = $this->normalizeTtl($ttl);
        if ($seconds !== null && $seconds <= 0) {
            return $this->delete($key);
        }

        $this->store[$key] = $value;
        if ($seconds !== null) {
            $this->expiresAt[$key] = time() + $seconds;
        } else {
            unset($this->expiresAt[$key]);
        }

        return true;
    }

    public function delete(string $key): bool
    {
        $this->assertValidKey($key);
        unset($this->store[$key], $this->expiresAt[$key]);

        return true;
    }

    public function clear(): bool
    {
        $this->store = [];
        $this->expiresAt = [];

        return true;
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
            if (is_string($key)) {
                $this->set($key, $value, $ttl);
            }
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

    public function has(string $key): bool
    {
        $this->assertValidKey($key);
        if (isset($this->expiresAt[$key]) && is_int($this->expiresAt[$key]) && time() >= $this->expiresAt[$key]) {
            unset($this->store[$key], $this->expiresAt[$key]);

            return false;
        }

        return array_key_exists($key, $this->store);
    }

    private function assertValidKey(string $key): void
    {
        if ($key === '' || preg_match('/[{}()\/\\\\@:]/', $key) === 1) {
            throw new class ('Invalid cache key') extends \InvalidArgumentException implements InvalidArgumentException {};
        }
    }

    private function normalizeTtl(null|int|DateInterval $ttl): ?int
    {
        if ($ttl === null || is_int($ttl)) {
            return $ttl;
        }

        $now = new DateTimeImmutable();

        return $now->add($ttl)->getTimestamp() - $now->getTimestamp();
    }
}
