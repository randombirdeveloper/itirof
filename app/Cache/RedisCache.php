<?php

declare(strict_types=1);

namespace App\Cache;

use App\Config\ConfigRepository;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\SiteContextInterface;
use App\Enums\CacheKey;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\CacheException;
use DateInterval;
use DateTimeImmutable;
use Redis;
use Throwable;

final class RedisCache implements CacheStoreInterface
{
    private static array $sharedValues = [];
    private static array $sharedExpires = [];
    private ?object $connection = null;
    private string $host = 'localhost';
    private Locale $locale = Locale::EN;

    public function __construct(
        private readonly ConfigInterface $config = new ConfigRepository(),
        ?object $client = null,
        private readonly ?ErrorHandlerInterface $errorHandler = null,
        private readonly ?SiteContextInterface $siteContext = null,
    ) {
        $this->connection = $client;
    }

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
        $client = $this->resolveClient();
        if ($client !== null && method_exists($client, 'incr')) {
            $cKey = $this->clientKey($key);
            $incrResult = $client->incr($cKey);
            $next = is_numeric($incrResult) ? (int) $incrResult : 1;
            if ($ttlSeconds > 0 && method_exists($client, 'expire')) {
                $ttlRes = method_exists($client, 'ttl') ? $client->ttl($cKey) : -1;
                ($next === 1 || (is_numeric($ttlRes) ? (int) $ttlRes : -1) < 0) && $client->expire($cKey, $ttlSeconds);
            }

            return $next;
        }
        $slot = $this->slotKey($key);
        $this->evictIfExpired($slot);
        $raw = self::$sharedValues[$slot] ?? null;
        $next = (is_string($raw) && preg_match('/^-?\d+$/', $raw) === 1 ? (int) $raw : 0) + 1;
        self::$sharedValues[$slot] = (string) $next;
        if ($ttlSeconds > 0 && ($next === 1 || !isset(self::$sharedExpires[$slot]))) {
            self::$sharedExpires[$slot] = time() + $ttlSeconds;
        }

        return $next;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->assertValidKey($key);
        $client = $this->resolveClient();
        if ($client !== null && method_exists($client, 'get')) {
            $raw = $client->get($this->clientKey($key));

            return is_string($raw) ? $this->decode($raw, $default) : (is_int($raw) ? $raw : $default);
        }
        $slot = $this->slotKey($key);
        if ($this->evictIfExpired($slot) || !isset(self::$sharedValues[$slot])) {
            return $default;
        }

        return is_string(self::$sharedValues[$slot]) ? $this->decode(self::$sharedValues[$slot], $default) : $default;
    }

    public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
    {
        $this->assertValidKey($key);
        $seconds = $this->normalizeTtl($ttl);
        if ($seconds !== null && $seconds <= 0) {
            return $this->delete($key);
        }
        $payload = json_encode(['v' => $value], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $client = $this->resolveClient();
        if ($client !== null) {
            $cKey = $this->clientKey($key);
            if ($seconds !== null && method_exists($client, 'setex')) {
                return (bool) $client->setex($cKey, $seconds, $payload);
            }
            if (method_exists($client, 'set')) {
                return (bool) $client->set($cKey, $payload);
            }
        }
        $slot = $this->slotKey($key);
        self::$sharedValues[$slot] = $payload;
        if ($seconds !== null) {
            self::$sharedExpires[$slot] = time() + $seconds;
        } else {
            unset(self::$sharedExpires[$slot]);
        }

        return true;
    }

    public function delete(string $key): bool
    {
        $this->assertValidKey($key);
        $client = $this->resolveClient();
        if ($client !== null && method_exists($client, 'del')) {
            $client->del($this->clientKey($key));

            return true;
        }
        $slot = $this->slotKey($key);
        unset(self::$sharedValues[$slot], self::$sharedExpires[$slot]);

        return true;
    }

    public function clear(): bool
    {
        $client = $this->resolveClient();
        if ($client !== null) {
            $pattern = ($this->siteContext !== null && !$this->siteContext->isPrimary()) ? $this->siteContext->cacheNamespace() . '.*' : '*';
            if ($pattern === '*' && method_exists($client, 'flushDB') && $client->flushDB() === true) {
                return true;
            }
            if (method_exists($client, 'keys') && method_exists($client, 'del')) {
                $keys = $client->keys($pattern);
                is_array($keys) && $keys !== [] && $client->del($keys);

                return true;
            }

            return false;
        }
        $prefix = $this->namespacePrefix();
        foreach (array_keys(self::$sharedValues) as $slot) {
            if (is_string($slot) && str_starts_with($slot, $prefix)) {
                unset(self::$sharedValues[$slot], self::$sharedExpires[$slot]);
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
        $client = $this->resolveClient();
        if ($client !== null && method_exists($client, 'exists')) {
            $exists = $client->exists($this->clientKey($key));

            return is_bool($exists) ? $exists : (is_numeric($exists) && (int) $exists > 0);
        }
        $slot = $this->slotKey($key);

        return !$this->evictIfExpired($slot) && isset(self::$sharedValues[$slot]);
    }

    private function resolveClient(): ?object
    {
        if ($this->connection !== null) {
            return $this->connection;
        }
        $env = $this->config->environment();
        if (($env === Environment::TESTING && getenv('REDIS_LIVE_TESTS') !== '1') || !class_exists(Redis::class)) {
            return $env === Environment::PRODUCTION ? throw new CacheException(LangKey::ERROR_INTERNAL) : null;
        }
        try {
            $redis = new Redis();
            $password = $this->config->getString(ConfigKey::REDIS_PASSWORD, '');
            $db = $this->config->getInt(ConfigKey::REDIS_DATABASE, 0);
            $ok = $redis->connect($this->config->getString(ConfigKey::REDIS_HOST, 'redis'), $this->config->getInt(ConfigKey::REDIS_PORT, 6379), 1.5) === true
                && ($password === '' || $redis->auth($password) === true)
                && ($db <= 0 || $redis->select($db) === true);

            return $ok ? ($this->connection = $redis) : throw new CacheException(LangKey::ERROR_INTERNAL);
        } catch (Throwable $exception) {
            if ($env === Environment::PRODUCTION) {
                throw new CacheException(LangKey::ERROR_INTERNAL, HttpStatus::INTERNAL_SERVER_ERROR, [], $exception);
            }
            $this->errorHandler?->report($exception);

            return null;
        }
    }

    private function namespacePrefix(): string
    {
        $siteNs = $this->siteContext !== null ? $this->siteContext->cacheNamespace() : 'default';

        return $this->config->getString(ConfigKey::REDIS_HOST, 'redis') . ':' . $this->config->getInt(ConfigKey::REDIS_PORT, 6379) . ':' . $this->config->getInt(ConfigKey::REDIS_DATABASE, 0) . ':' . $siteNs . '|';
    }

    private function clientKey(string $key): string
    {
        return ($this->siteContext !== null && !$this->siteContext->isPrimary()) ? $this->siteContext->cacheNamespace() . '.' . $key : $key;
    }

    private function slotKey(string $key): string
    {
        return $this->namespacePrefix() . $key;
    }

    private function evictIfExpired(string $slot): bool
    {
        $expires = self::$sharedExpires[$slot] ?? null;
        if (is_int($expires) && time() >= $expires) {
            unset(self::$sharedValues[$slot], self::$sharedExpires[$slot]);

            return true;
        }

        return false;
    }

    private function decode(string $raw, mixed $default): mixed
    {
        if (preg_match('/^-?\d+$/', $raw) === 1) {
            return (int) $raw;
        }
        $decoded = json_decode($raw, true, 512);

        return json_last_error() === JSON_ERROR_NONE && is_array($decoded) && array_key_exists('v', $decoded) ? $decoded['v'] : $default;
    }

    private function assertValidKey(string $key): void
    {
        if ($key === '' || preg_match('/[{}()\/\\\\@:]/', $key) === 1) {
            throw new CacheException(LangKey::ERROR_CACHE_INVALID_KEY);
        }
    }

    private function normalizeTtl(null|int|DateInterval $ttl): ?int
    {
        return ($ttl === null || is_int($ttl)) ? $ttl : (new DateTimeImmutable())->add($ttl)->getTimestamp() - (new DateTimeImmutable())->getTimestamp();
    }
}
