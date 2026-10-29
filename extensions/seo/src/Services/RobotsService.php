<?php

declare(strict_types=1);

namespace Extensions\Seo\Services;

use App\Config\FileConfig;
use App\Contracts\ConfigInterface;
use App\Enums\ConfigKey;
use Extensions\Seo\Enums\SeoSettingKey;
use Extensions\Seo\Repositories\SeoSettingRepository;

final readonly class RobotsService
{
    private const string DEFAULT_ROBOTS = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /yonetim";

    public function __construct(
        private ConfigInterface $config,
        private SeoSettingRepository $settingRepo,
    ) {}

    public function generate(): string
    {
        $settings = $this->settingRepo->getMap();
        $customTxt = $this->settingRepo->str($settings, SeoSettingKey::ROBOTS_TXT->value, self::DEFAULT_ROBOTS);
        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $sitemapUrl = $siteUrl . '/sitemap.xml';

        $output = trim($customTxt);
        if (!str_contains($output, 'Sitemap:')) {
            $output .= "\n\nSitemap: " . $sitemapUrl;
        }

        return $output . "\n";
    }
}
