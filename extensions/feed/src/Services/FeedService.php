<?php

declare(strict_types=1);

namespace Extensions\Feed\Services;

use App\Config\FileConfig;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\HookDispatcherInterface;
use App\Enums\ConfigKey;
use App\Enums\HookName;
use Extensions\Feed\DTO\FeedItem;
use Extensions\Feed\DTO\FeedSettingsDto;
use Extensions\Feed\DTO\Request\UpdateFeedSettingsRequest;
use Extensions\Feed\Enums\FeedSettingKey;
use Extensions\Feed\Repositories\FeedSettingRepository;

final readonly class FeedService
{
    private const string CACHE_RSS_PREFIX = 'feed_rss_';
    private const string CACHE_JSON_PREFIX = 'feed_json_';

    public function __construct(
        private HookDispatcherInterface $hooks,
        private ConfigInterface $config,
        private CacheStoreInterface $cache,
        private FeedSettingRepository $settingRepo,
    ) {}

    public function isRssEnabled(): bool
    {
        $settings = $this->settingRepo->getMap();

        return $this->settingRepo->bool($settings, FeedSettingKey::RSS_ENABLED->value, true);
    }

    public function isJsonFeedEnabled(): bool
    {
        $settings = $this->settingRepo->getMap();

        return $this->settingRepo->bool($settings, FeedSettingKey::JSON_FEED_ENABLED->value, true);
    }

    public function getSettingsDto(): FeedSettingsDto
    {
        $settings = $this->settingRepo->getMap();

        return new FeedSettingsDto(
            rssEnabled: $this->settingRepo->bool($settings, FeedSettingKey::RSS_ENABLED->value, true),
            jsonFeedEnabled: $this->settingRepo->bool($settings, FeedSettingKey::JSON_FEED_ENABLED->value, true),
            ogImageEnabled: $this->settingRepo->bool($settings, FeedSettingKey::OG_IMAGE_ENABLED->value, true),
            feedLimit: $this->settingRepo->num($settings, FeedSettingKey::FEED_LIMIT->value, 50),
            feedCacheTtl: $this->settingRepo->num($settings, FeedSettingKey::FEED_CACHE_TTL->value, 300),
            feedTitle: $this->settingRepo->string($settings, FeedSettingKey::FEED_TITLE->value, 'Latest Confessions'),
            feedDescription: $this->settingRepo->string($settings, FeedSettingKey::FEED_DESCRIPTION->value, 'Community confessions and stories'),
        );
    }

    public function updateSettings(UpdateFeedSettingsRequest $dto): void
    {
        $this->settingRepo->upsert(
            FeedSettingKey::RSS_ENABLED->value,
            in_array(strtolower(trim($dto->rss_enabled)), ['1', 'true', 'yes', 'on'], true) ? '1' : '0',
        );
        $this->settingRepo->upsert(
            FeedSettingKey::JSON_FEED_ENABLED->value,
            in_array(strtolower(trim($dto->json_feed_enabled)), ['1', 'true', 'yes', 'on'], true) ? '1' : '0',
        );
        $this->settingRepo->upsert(
            FeedSettingKey::OG_IMAGE_ENABLED->value,
            in_array(strtolower(trim($dto->og_image_enabled)), ['1', 'true', 'yes', 'on'], true) ? '1' : '0',
        );
        $this->settingRepo->upsert(FeedSettingKey::FEED_LIMIT->value, (string) max(1, min(200, $dto->feed_limit)));
        $this->settingRepo->upsert(FeedSettingKey::FEED_CACHE_TTL->value, (string) max(0, $dto->feed_cache_ttl));
        $this->settingRepo->upsert(FeedSettingKey::FEED_TITLE->value, trim($dto->feed_title) !== '' ? trim($dto->feed_title) : 'Latest Confessions');
        $this->settingRepo->upsert(FeedSettingKey::FEED_DESCRIPTION->value, trim($dto->feed_description));
        $this->clearCache();
    }

    public function renderRss(string $locale = 'en', bool $fresh = false): string
    {
        $settings = $this->settingRepo->getMap();
        $ttl = $this->settingRepo->num($settings, FeedSettingKey::FEED_CACHE_TTL->value, 300);
        $cacheKey = self::CACHE_RSS_PREFIX . $locale;

        if (!$fresh && $ttl > 0) {
            $cached = $this->cache->get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $items = $this->fetchItems($locale, $settings);
        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $title = $this->settingRepo->string($settings, FeedSettingKey::FEED_TITLE->value, 'Latest Confessions');
        $desc = $this->settingRepo->string($settings, FeedSettingKey::FEED_DESCRIPTION->value, 'Community confessions and stories');
        $selfUrl = $siteUrl . '/' . $locale . '/feed.xml';

        $xml = $this->buildRssXml($items, $siteUrl, $title, $desc, $locale, $selfUrl);

        if ($ttl > 0) {
            $this->cache->set($cacheKey, $xml, $ttl);
        }

        return $xml;
    }

    public function renderJson(string $locale = 'en', bool $fresh = false): string
    {
        $settings = $this->settingRepo->getMap();
        $ttl = $this->settingRepo->num($settings, FeedSettingKey::FEED_CACHE_TTL->value, 300);
        $cacheKey = self::CACHE_JSON_PREFIX . $locale;

        if (!$fresh && $ttl > 0) {
            $cached = $this->cache->get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $items = $this->fetchItems($locale, $settings);
        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $title = $this->settingRepo->string($settings, FeedSettingKey::FEED_TITLE->value, 'Latest Confessions');
        $desc = $this->settingRepo->string($settings, FeedSettingKey::FEED_DESCRIPTION->value, 'Community confessions and stories');
        $selfUrl = $siteUrl . '/' . $locale . '/feed.json';

        $jsonItems = [];
        foreach ($items as $item) {
            if (!$item instanceof FeedItem) {
                continue;
            }
            $entry = [
                'id' => $item->id,
                'url' => $item->url,
                'title' => $item->title,
                'content_text' => $item->content,
                'date_published' => $item->publishedAt,
            ];
            if ($item->author !== null && $item->author !== '') {
                $entry['authors'] = [['name' => $item->author]];
            }
            if ($item->imageUrl !== null && $item->imageUrl !== '') {
                $entry['image'] = $item->imageUrl;
            }
            $jsonItems[] = $entry;
        }

        $payload = [
            'version' => 'https://jsonfeed.org/version/1.1',
            'title' => $title,
            'home_page_url' => $siteUrl . '/' . $locale,
            'feed_url' => $selfUrl,
            'description' => $desc,
            'items' => $jsonItems,
        ];

        $json = (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($ttl > 0) {
            $this->cache->set($cacheKey, $json, $ttl);
        }

        return $json;
    }

    public function clearCache(): void
    {
        $this->cache->delete(self::CACHE_RSS_PREFIX . 'en');
        $this->cache->delete(self::CACHE_RSS_PREFIX . 'tr');
        $this->cache->delete(self::CACHE_JSON_PREFIX . 'en');
        $this->cache->delete(self::CACHE_JSON_PREFIX . 'tr');
    }

    public function fetchItems(string $locale, array $settings): array
    {
        $limit = $this->settingRepo->num($settings, FeedSettingKey::FEED_LIMIT->value, 50);
        $hookResult = $this->hooks->filter(HookName::FEED_ITEMS, [
            'items' => [],
            'limit' => $limit,
            'locale' => $locale,
        ]);

        if (is_array($hookResult) && isset($hookResult['items']) && is_array($hookResult['items'])) {
            $items = [];
            foreach ($hookResult['items'] as $it) {
                if ($it instanceof FeedItem) {
                    $items[] = $it;
                }
            }
            if ($items !== []) {
                return array_slice($items, 0, $limit);
            }
        }

        return [];
    }

    private function buildRssXml(array $items, string $siteUrl, string $title, string $desc, string $locale, string $selfUrl): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">',
            '  <channel>',
            '    <title>' . htmlspecialchars($title, ENT_XML1, 'UTF-8') . '</title>',
            '    <link>' . htmlspecialchars($siteUrl . '/' . $locale, ENT_XML1, 'UTF-8') . '</link>',
            '    <description>' . htmlspecialchars($desc, ENT_XML1, 'UTF-8') . '</description>',
            '    <language>' . htmlspecialchars($locale, ENT_XML1, 'UTF-8') . '</language>',
            '    <lastBuildDate>' . date(DATE_RFC2822) . '</lastBuildDate>',
            '    <atom:link href="' . htmlspecialchars($selfUrl, ENT_XML1, 'UTF-8') . '" rel="self" type="application/rss+xml" />',
        ];

        foreach ($items as $item) {
            if (!$item instanceof FeedItem) {
                continue;
            }
            $safeCdataContent = str_replace(']]>', ']]]]><![CDATA[>', $item->content);
            $lines[] = '    <item>';
            $lines[] = '      <title>' . htmlspecialchars($item->title, ENT_XML1, 'UTF-8') . '</title>';
            $lines[] = '      <link>' . htmlspecialchars($item->url, ENT_XML1, 'UTF-8') . '</link>';
            $lines[] = '      <description><![CDATA[' . $safeCdataContent . ']]></description>';
            $lines[] = '      <pubDate>' . htmlspecialchars($item->publishedAt, ENT_XML1, 'UTF-8') . '</pubDate>';
            $lines[] = '      <guid isPermaLink="true">' . htmlspecialchars($item->url, ENT_XML1, 'UTF-8') . '</guid>';
            if ($item->author !== null && $item->author !== '') {
                $lines[] = '      <author>' . htmlspecialchars($item->author, ENT_XML1, 'UTF-8') . '</author>';
            }
            $lines[] = '    </item>';
        }

        $lines[] = '  </channel>';
        $lines[] = '</rss>';

        return implode("\n", $lines);
    }
}
