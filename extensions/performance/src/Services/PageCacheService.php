<?php

declare(strict_types=1);

namespace Extensions\Performance\Services;

use App\Contracts\CacheStoreInterface;
use App\Contracts\SessionInterface;
use App\Enums\SessionKey;
use App\Support\HtmlMinifier;
use Extensions\Performance\Enums\PerformanceSettingKey;
use Extensions\Performance\Repositories\PerformanceSettingRepository;
use Psr\Http\Message\ServerRequestInterface;

final readonly class PageCacheService
{
    public const string CSRF_PLACEHOLDER = '<!--__PF_CSRF_TOKEN__-->';
    public const string NONCE_PLACEHOLDER = '__PF_CSP_NONCE__';

    public function __construct(
        private CacheStoreInterface $cache,
        private PerformanceSettingRepository $settingRepo = new PerformanceSettingRepository(),
    ) {}

    public function isEnabled(): bool
    {
        $settings = $this->settingRepo->getMap();

        return $this->settingRepo->bool($settings, PerformanceSettingKey::PAGE_CACHE_ENABLED->value, true);
    }

    public function ttl(): int
    {
        $settings = $this->settingRepo->getMap();

        return $this->settingRepo->num($settings, PerformanceSettingKey::PAGE_CACHE_TTL->value, 3600);
    }

    public function shouldCache(ServerRequestInterface $request): bool
    {
        if (strtoupper($request->getMethod()) !== 'GET') {
            return false;
        }

        $path = $request->getUri()->getPath();
        if (str_starts_with($path, '/admin')
            || str_starts_with($path, '/yonetim')
            || str_starts_with($path, '/actions')
            || str_starts_with($path, '/islemler')
            || str_starts_with($path, '/api')) {
            return false;
        }

        if ($request->getAttribute('user') !== null || is_numeric($request->getAttribute('user_id'))) {
            return false;
        }

        return $this->isEnabled();
    }

    public function resolveCacheKey(ServerRequestInterface $request): string
    {
        $settings = $this->settingRepo->getMap();
        $version = $this->settingRepo->str($settings, PerformanceSettingKey::CACHE_VERSION->value, '1');
        $locale = is_string($request->getAttribute('locale')) ? (string) $request->getAttribute('locale') : '';
        $raw = $locale . ':' . $request->getUri()->getPath() . '?' . $request->getUri()->getQuery();
        $hash = hash('xxh128', $raw);

        return 'pf_pc_v' . $version . '_' . $hash;
    }

    public function liveHits(): int
    {
        $val = $this->cache->get('pf_hits', 0);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function liveMisses(): int
    {
        $val = $this->cache->get('pf_misses', 0);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function getCached(string $cacheKey, ?SessionInterface $session, ?string $nonce): ?string
    {
        $cached = $this->cache->get($cacheKey);
        if (!is_string($cached) || $cached === '') {
            $this->recordMiss();

            return null;
        }

        $this->recordHit();

        $html = $cached;
        if ($session !== null) {
            $csrf = $session->get(SessionKey::CSRF_TOKEN);
            $token = is_string($csrf) ? $csrf : '';
            if ($token !== '') {
                $html = str_replace(self::CSRF_PLACEHOLDER, $token, $html);
            }
        }
        if ($nonce !== null && $nonce !== '') {
            $html = str_replace(self::NONCE_PLACEHOLDER, $nonce, $html);
        }

        return $html;
    }

    private function recordHit(): void
    {
        $current = $this->cache->get('pf_hits', 0);
        $this->cache->set('pf_hits', (is_numeric($current) ? (int) $current : 0) + 1, 86400);
    }

    private function recordMiss(): void
    {
        $current = $this->cache->get('pf_misses', 0);
        $this->cache->set('pf_misses', (is_numeric($current) ? (int) $current : 0) + 1, 86400);
    }

    public function store(string $cacheKey, string $html, ?SessionInterface $session, ?string $nonce): void
    {
        $minifier = new HtmlMinifier();
        $sanitized = $minifier->minify($html);
        if ($session !== null) {
            $csrf = $session->get(SessionKey::CSRF_TOKEN);
            $token = is_string($csrf) ? $csrf : '';
            if ($token !== '') {
                $sanitized = str_replace($token, self::CSRF_PLACEHOLDER, $sanitized);
            }
        }
        if ($nonce !== null && $nonce !== '') {
            $sanitized = str_replace($nonce, self::NONCE_PLACEHOLDER, $sanitized);
        }

        $this->cache->set($cacheKey, $sanitized, $this->ttl());
    }

    public function purge(): void
    {
        $settings = $this->settingRepo->getMap();
        $current = $this->settingRepo->num($settings, PerformanceSettingKey::CACHE_VERSION->value, 1);
        $this->settingRepo->upsert(PerformanceSettingKey::CACHE_VERSION->value, (string) ($current + 1));
    }
}
