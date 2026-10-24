<?php

declare(strict_types=1);

namespace App\Security;

use App\Cache\RedisCache;
use App\Config\ConfigRepository;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\RateLimiterInterface;
use App\Enums\CacheKey;
use App\Enums\ConfigKey;
use App\Enums\LangKey;
use App\Exceptions\RateLimitException;

final readonly class RateLimiter implements RateLimiterInterface
{
    public function __construct(
        private CacheStoreInterface $cache = new RedisCache(),
        private ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function hit(string $bucket, ?int $maxAttempts = null, int $windowSeconds = 60): int
    {
        $limit = $maxAttempts ?? $this->config->getInt(ConfigKey::SECURITY_RATE_LIMIT, 60);
        $count = $this->cache->incrementScoped(CacheKey::RATE_LIMIT, $bucket, $windowSeconds);

        if ($count > $limit) {
            throw new RateLimitException(
                LangKey::ERROR_TOO_MANY_REQUESTS,
                ['bucket' => $bucket, 'limit' => $limit],
                $windowSeconds,
            );
        }

        return max(0, $limit - $count);
    }

    public function remaining(string $bucket, ?int $maxAttempts = null): int
    {
        $limit = $maxAttempts ?? $this->config->getInt(ConfigKey::SECURITY_RATE_LIMIT, 60);
        $current = $this->cache->getScoped(CacheKey::RATE_LIMIT, $bucket, 0);
        $count = is_numeric($current) ? (int) $current : 0;

        return max(0, $limit - $count);
    }

    public function clear(string $bucket): void
    {
        $this->cache->deleteScoped(CacheKey::RATE_LIMIT, $bucket);
    }
}
