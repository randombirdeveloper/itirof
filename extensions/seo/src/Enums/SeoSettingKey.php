<?php

declare(strict_types=1);

namespace Extensions\Seo\Enums;

enum SeoSettingKey: string
{
    case TITLE_TEMPLATE = 'title_template';
    case DEFAULT_DESCRIPTION = 'default_description';
    case DEFAULT_KEYWORDS = 'default_keywords';
    case DEFAULT_OG_IMAGE = 'default_og_image';
    case ROBOTS_TXT = 'robots_txt';
    case SITEMAP_ENABLED = 'sitemap_enabled';
    case SITEMAP_CACHE_TTL = 'sitemap_cache_ttl';

    public function label(): string
    {
        return $this->value;
    }
}
