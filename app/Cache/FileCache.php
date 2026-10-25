<?php

declare(strict_types=1);

namespace App\Cache;

use App\Config\FileConfig;
use App\Contracts\CacheStoreInterface;
use App\Contracts\SiteContextInterface;
use App\Enums\CacheKey;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\CacheException;
use Closure;
use DateInterval;
use DateTimeImmutable;
use stdClass;

final class FileCache implements CacheStoreInterface
{
    private string $host = 'localhost';
    private Locale $locale = Locale::EN;

    public function __construct(
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly ?Closure $clock = null,
        private readonly ?SiteContextInterface $siteContext = null,
    ) {}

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

    public function incrementScoped(CacheKey $prefix, string $identifier, int $ttlSeconds = 60): int
    {
        $key = $prefix->build($identifier, $this->host, $this->locale);
        $this->assertValidKey($key);
        $this->ensureStoreDirectory();

        $filePath = $this->filePathForKey($key);
        $handle = fopen($filePath, 'c+b');
        if ($handle === false) {
            return 1;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return 1;
            }

            rewind($handle);
            $raw = stream_get_contents($handle);
            $now = $this->now();
            $current = 0;
            $expiresAt = $ttlSeconds > 0 ? $now + $ttlSeconds : null;

            if (is_string($raw) && $raw !== '') {
                $entry = $this->decodeEntry($raw);
                if ($entry !== null && !$this->isExpired($entry['e'], $now)) {
                    $val = $entry['v'];
                    $current = is_int($val) ? $val : (is_numeric($val) ? (int) $val : 0);
                    if (is_int($entry['e'])) {
                        $expiresAt = $entry['e'];
                    }
                }
            }

            $next = $current + 1;
            $payload = json_encode(['v' => $next, 'e' => $expiresAt], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, $payload);
            fflush($handle);
            flock($handle, LOCK_UN);

            return $next;
        } finally {
            fclose($handle);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->assertValidKey($key);
        $filePath = $this->filePathForKey($key);
        if (!is_file($filePath)) {
            return $default;
        }

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            return $default;
        }

        try {
            if (!flock($handle, LOCK_SH)) {
                return $default;
            }
            $raw = stream_get_contents($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }

        if (!is_string($raw) || $raw === '') {
            return $default;
        }

        $entry = $this->decodeEntry($raw);
        if ($entry === null) {
            return $default;
        }

        if ($this->isExpired($entry['e'], $this->now())) {
            $this->delete($key);

            return $default;
        }

        return $entry['v'];
    }

    public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
    {
        $this->assertValidKey($key);
        $seconds = $this->normalizeTtl($ttl);
        if ($seconds !== null && $seconds <= 0) {
            return $this->delete($key);
        }

        $this->ensureStoreDirectory();
        if (random_int(1, 100) === 1) {
            $this->pruneExpired();
        }
        $expiresAt = $seconds !== null ? $this->now() + $seconds : null;
        $payload = json_encode(['v' => $value, 'e' => $expiresAt], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        return file_put_contents($this->filePathForKey($key), $payload, LOCK_EX) !== false;
    }

    public function pruneExpired(): int
    {
        $dir = $this->storeDirectory();
        $files = is_dir($dir) ? glob($dir . DIRECTORY_SEPARATOR . '*.cache') : false;
        if (!is_array($files)) {
            return 0;
        }
        $now = $this->now();
        $removed = 0;
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $entry = $this->decodeEntry((string) file_get_contents($file));
            if ($entry !== null && $this->isExpired($entry['e'], $now) && unlink($file)) {
                ++$removed;
            }
        }

        return $removed;
    }

    public function delete(string $key): bool
    {
        $this->assertValidKey($key);
        $filePath = $this->filePathForKey($key);
        if (is_file($filePath)) {
            unlink($filePath);
        }

        return true;
    }

    public function clear(): bool
    {
        $dir = $this->storeDirectory();
        $files = is_dir($dir) ? glob($dir . DIRECTORY_SEPARATOR . '*.cache') : false;
        if (is_array($files)) {
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }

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

    public function has(string $key): bool
    {
        $this->assertValidKey($key);
        $sentinel = new stdClass();

        return $this->get($key, $sentinel) !== $sentinel;
    }

    private function storeDirectory(): string
    {
        $base = $this->fileConfig->path(FileConfig::STORAGE_CACHE_STORE);
        $ns = $this->siteContext !== null ? $this->siteContext->cacheNamespace() : 'default';

        return $ns !== '' && $ns !== 'default' ? $base . DIRECTORY_SEPARATOR . $ns : $base;
    }

    private function ensureStoreDirectory(): void
    {
        $dir = $this->storeDirectory();
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }

    private function filePathForKey(string $key): string
    {
        return $this->storeDirectory() . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.cache';
    }

    private function decodeEntry(string $raw): ?array
    {
        $decoded = json_decode($raw, true, 512);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded) || !array_key_exists('v', $decoded)) {
            return null;
        }
        $expires = $decoded['e'] ?? null;

        return ['v' => $decoded['v'], 'e' => is_int($expires) ? $expires : null];
    }

    private function isExpired(mixed $expiresAt, int $now): bool
    {
        return is_int($expiresAt) && $now >= $expiresAt;
    }

    private function now(): int
    {
        $val = $this->clock !== null ? ($this->clock)() : null;

        return is_int($val) ? $val : time();
    }

    private function assertValidKey(string $key): void
    {
        if ($key === '' || preg_match('/[{}()\/\\\\@:]/', $key) === 1) {
            throw new CacheException(LangKey::ERROR_CACHE_INVALID_KEY);
        }
    }

    private function normalizeTtl(null|int|DateInterval $ttl): ?int
    {
        return ($ttl === null || is_int($ttl))
            ? $ttl
            : (new DateTimeImmutable())->add($ttl)->getTimestamp() - (new DateTimeImmutable())->getTimestamp();
    }
}
