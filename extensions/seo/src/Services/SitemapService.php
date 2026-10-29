<?php

declare(strict_types=1);

namespace Extensions\Seo\Services;

use App\Config\FileConfig;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\HookDispatcherInterface;
use App\Enums\ConfigKey;
use App\Enums\HookName;
use Extensions\Seo\DTO\SitemapEntry;
use Extensions\Seo\Enums\SeoChangeFreq;
use Extensions\Seo\Enums\SeoSettingKey;
use Extensions\Seo\Repositories\SeoSettingRepository;

final readonly class SitemapService
{
    private const string CACHE_KEY = 'seo_sitemap_xml';

    public function __construct(
        private HookDispatcherInterface $hooks,
        private ConfigInterface $config,
        private CacheStoreInterface $cache,
        private SeoSettingRepository $settingRepo,
    ) {}

    public function generate(bool $fresh = false): string
    {
        $settings = $this->settingRepo->getMap();
        $ttl = $this->settingRepo->num($settings, SeoSettingKey::SITEMAP_CACHE_TTL->value, 3600);

        if (!$fresh && $ttl > 0) {
            $cached = $this->cache->get(self::CACHE_KEY);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $entries = [
            new SitemapEntry(loc: $siteUrl . '/en', lastmod: date('Y-m-d'), changefreq: SeoChangeFreq::DAILY, priority: 1.0),
            new SitemapEntry(loc: $siteUrl . '/tr', lastmod: date('Y-m-d'), changefreq: SeoChangeFreq::DAILY, priority: 1.0),
        ];

        $hookResult = $this->hooks->filter(HookName::SEO_SITEMAP_ENTRIES, [
            'entries' => $entries,
            'site_url' => $siteUrl,
        ]);

        $finalEntries = is_array($hookResult) && isset($hookResult['entries']) && is_array($hookResult['entries'])
            ? $hookResult['entries']
            : $entries;

        $xml = $this->renderXml($finalEntries);

        if ($ttl > 0) {
            $this->cache->set(self::CACHE_KEY, $xml, $ttl);
        }

        return $xml;
    }

    public function clearCache(): void
    {
        $this->cache->delete(self::CACHE_KEY);
    }

    private function renderXml(array $entries): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($entries as $entry) {
            if (!$entry instanceof SitemapEntry) {
                continue;
            }
            $lines[] = '  <url>';
            $lines[] = '    <loc>' . htmlspecialchars($entry->loc, ENT_XML1, 'UTF-8') . '</loc>';
            if ($entry->lastmod !== null && $entry->lastmod !== '') {
                $lines[] = '    <lastmod>' . htmlspecialchars($entry->lastmod, ENT_XML1, 'UTF-8') . '</lastmod>';
            }
            if ($entry->changefreq !== null) {
                $lines[] = '    <changefreq>' . $entry->changefreq->value . '</changefreq>';
            }
            if ($entry->priority !== null) {
                $lines[] = '    <priority>' . number_format($entry->priority, 1, '.', '') . '</priority>';
            }
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines);
    }
}
