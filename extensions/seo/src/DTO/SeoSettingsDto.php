<?php

declare(strict_types=1);

namespace Extensions\Seo\DTO;

final readonly class SeoSettingsDto
{
    public function __construct(
        public string $titleTemplate = '%title% - %site_name%',
        public string $defaultDescription = '',
        public string $defaultKeywords = '',
        public string $defaultOgImage = '',
        public string $robotsTxt = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /yonetim",
        public bool $sitemapEnabled = true,
        public int $sitemapCacheTtl = 3600,
    ) {}
}
