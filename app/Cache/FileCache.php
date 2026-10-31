<?php

declare(strict_types=1);

namespace App\Cache;

use App\Config\FileConfig;
use App\Contracts\CacheStoreInterface;
use App\Contracts\SiteContextInterface;
use App\Enums\CacheKey;
use Closure;
use DateInterval;
use stdClass;

final class FileCache implements CacheStoreInterface
{
    use CacheStoreTrait;

    public function __construct(
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly ?Closure $clock = null,
        private readonly ?SiteContextInterface $siteContext = null,
    ) {}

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
                    $expiresAt = is_int($entry['e']) ? $entry['e'] : $expiresAt;
                }
            }
            $next = $current + 1;
            $payload = json_encode(['k' => $key, 'v' => $next, 'e' => $expiresAt], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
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
        $entry = (is_string($raw) && $raw !== '') ? $this->decodeEntry($raw) : null;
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
        random_int(1, 100) === 1 && $this->pruneExpired();
        $expiresAt = $seconds !== null ? $this->now() + $seconds : null;
        $payload = json_encode(['k' => $key, 'v' => $value, 'e' => $expiresAt], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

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
        is_file($filePath) && unlink($filePath);

        return true;
    }

    public function deleteByPrefix(string $prefix): int
    {
        $clean = trim($prefix);
        if ($clean === '') {
            return 0;
        }
        $dir = $this->storeDirectory();
        $files = is_dir($dir) ? glob($dir . DIRECTORY_SEPARATOR . '*.cache') : false;
        if (!is_array($files)) {
            return 0;
        }
        $removed = 0;
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $entry = $this->decodeEntry((string) file_get_contents($file));
            if ($entry !== null && is_string($entry['k']) && str_starts_with($entry['k'], $clean) && unlink($file)) {
                ++$removed;
            }
        }

        return $removed;
    }

    public function clear(): bool
    {
        $dir = $this->storeDirectory();
        $files = is_dir($dir) ? glob($dir . DIRECTORY_SEPARATOR . '*.cache') : false;
        if (is_array($files)) {
            foreach ($files as $file) {
                is_file($file) && unlink($file);
            }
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
        !is_dir($dir) && mkdir($dir, 0775, true);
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
        $key = $decoded['k'] ?? null;

        return ['k' => is_string($key) ? $key : null, 'v' => $decoded['v'], 'e' => is_int($expires) ? $expires : null];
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
}
