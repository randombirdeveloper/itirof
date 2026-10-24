<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Contracts\CacheStoreInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CacheKey;
use App\Enums\Locale;
use Extensions\Confession\Repositories\SettingRepository;

final readonly class SettingService
{
    private const string CACHE_ID_PREFIX = 'cf_settings_map_';

    public function __construct(
        private SettingRepository $settings,
        private TranslatorInterface $translator,
        private CacheStoreInterface $cache,
    ) {}

    public function all(?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $cacheId = self::CACHE_ID_PREFIX . $activeLocale->value;
        $cached = $this->cache->getScoped(CacheKey::VIEW, $cacheId);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $map = $this->settings->findAllMap($activeLocale);
        } catch (\Throwable) {
            return [];
        }

        if ($map !== []) {
            $this->cache->setScoped(CacheKey::VIEW, $cacheId, $map);
        }

        return $map;
    }

    public function get(string $key, string $default = '', ?Locale $locale = null): string
    {
        $map = $this->all($locale);
        $val = $map[$key] ?? null;

        return is_string($val) && $val !== '' ? $val : $default;
    }
}
