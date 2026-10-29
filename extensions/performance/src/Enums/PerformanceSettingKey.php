<?php

declare(strict_types=1);

namespace Extensions\Performance\Enums;

enum PerformanceSettingKey: string
{
    case PAGE_CACHE_ENABLED = 'page_cache_enabled';
    case PAGE_CACHE_TTL = 'page_cache_ttl';
    case SPECULATION_RULES_ENABLED = 'speculation_rules_enabled';
    case SPECULATION_MODE = 'speculation_mode';
    case WEB_VITALS_ENABLED = 'web_vitals_enabled';
    case CACHE_VERSION = 'cache_version';
    case CACHE_HITS = 'cache_hits';
    case CACHE_MISSES = 'cache_misses';

    public function label(): string
    {
        return $this->value;
    }
}
