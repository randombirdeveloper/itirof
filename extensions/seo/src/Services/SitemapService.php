<?php

declare(strict_types=1);

namespace Extensions\Seo\Services;

use App\Config\FileConfig;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\HookDispatcherInterface;
use App\Enums\ConfigKey;
use App\Enums\HookName;
use Extensions\Seo\DTO\Request\StoreSeoMetaRuleRequest;
use Extensions\Seo\DTO\Request\StoreSeoRedirectRequest;
use Extensions\Seo\DTO\Request\UpdateSeoMetaRuleRequest;
use Extensions\Seo\DTO\Request\UpdateSeoRedirectRequest;
use Extensions\Seo\DTO\Request\UpdateSeoSettingsRequest;
use Extensions\Seo\DTO\SitemapEntry;
use Extensions\Seo\Entities\SeoMetaRule;
use Extensions\Seo\Entities\SeoRedirect;
use Extensions\Seo\Enums\SeoChangeFreq;
use Extensions\Seo\Enums\SeoColumn;
use Extensions\Seo\Enums\SeoSettingKey;
use Extensions\Seo\Repositories\SeoMetaRuleRepository;
use Extensions\Seo\Repositories\SeoRedirectRepository;
use Extensions\Seo\Repositories\SeoSettingRepository;

final readonly class SitemapService
{
    private const string CACHE_KEY = 'seo_sitemap_xml';

    public function __construct(
        private HookDispatcherInterface $hooks,
        private ConfigInterface $config,
        private CacheStoreInterface $cache,
        private SeoSettingRepository $settingRepo,
        private SeoMetaRuleRepository $metaRuleRepo = new SeoMetaRuleRepository(),
        private SeoRedirectRepository $redirectRepo = new SeoRedirectRepository(),
    ) {}

    public function getAdminSnapshot(): array
    {
        return [
            'settings' => $this->settingRepo->getMap(),
            'rules' => $this->metaRuleRepo->findAll(),
            'redirects' => $this->redirectRepo->findAll(),
        ];
    }

    public function storeRule(StoreSeoMetaRuleRequest $dto): ?SeoMetaRule
    {
        $pattern = trim($dto->path_pattern);
        if ($pattern === '') {
            return null;
        }

        return $this->metaRuleRepo->save(new SeoMetaRule([
            SeoColumn::PATH_PATTERN->value => '/' . ltrim($pattern, '/'),
            SeoColumn::TITLE->value => $this->nullableTrim($dto->title),
            SeoColumn::DESCRIPTION->value => $this->nullableTrim($dto->description),
            SeoColumn::KEYWORDS->value => $this->nullableTrim($dto->keywords),
            SeoColumn::ROBOTS->value => $this->nullableTrim($dto->robots),
            SeoColumn::OG_IMAGE->value => $this->nullableTrim($dto->og_image),
            SeoColumn::IS_ACTIVE->value => in_array(strtolower(trim($dto->is_active)), ['1', 'true', 'yes', 'on'], true),
        ]));
    }

    public function updateRule(UpdateSeoMetaRuleRequest $dto): ?SeoMetaRule
    {
        $rule = $this->metaRuleRepo->findById($dto->id);
        $pattern = trim($dto->path_pattern);
        if (!$rule instanceof SeoMetaRule || $pattern === '') {
            return null;
        }

        $rule->fill([
            SeoColumn::PATH_PATTERN->value => '/' . ltrim($pattern, '/'),
            SeoColumn::TITLE->value => $this->nullableTrim($dto->title),
            SeoColumn::DESCRIPTION->value => $this->nullableTrim($dto->description),
            SeoColumn::KEYWORDS->value => $this->nullableTrim($dto->keywords),
            SeoColumn::ROBOTS->value => $this->nullableTrim($dto->robots),
            SeoColumn::OG_IMAGE->value => $this->nullableTrim($dto->og_image),
            SeoColumn::IS_ACTIVE->value => in_array(strtolower(trim($dto->is_active)), ['1', 'true', 'yes', 'on'], true),
        ]);

        return $this->metaRuleRepo->save($rule);
    }

    public function deleteRule(int $id): bool
    {
        return $this->metaRuleRepo->deleteById($id);
    }

    public function storeRedirect(StoreSeoRedirectRequest $dto): ?SeoRedirect
    {
        $cleanSrc = (string) preg_replace('/[\x00-\x1F\x7F]/', '', trim($dto->source_path));
        $cleanTarget = (string) preg_replace('/[\x00-\x1F\x7F]/', '', trim($dto->target_url));
        if ($cleanSrc === '' || $cleanTarget === '') {
            return null;
        }

        $normalizedSrc = '/' . ltrim($cleanSrc, '/');
        $isSafeTarget = (str_starts_with($cleanTarget, '/') && preg_match('#^/[\s/\\\\]#', $cleanTarget) !== 1)
            || preg_match('#^https?://#i', $cleanTarget) === 1;
        if (!$isSafeTarget || $cleanTarget === $normalizedSrc) {
            return null;
        }

        $status = in_array($dto->status_code, [301, 302, 307, 308], true) ? $dto->status_code : 301;

        return $this->redirectRepo->save(new SeoRedirect([
            SeoColumn::SOURCE_PATH->value => $normalizedSrc,
            SeoColumn::TARGET_URL->value => $cleanTarget,
            SeoColumn::STATUS_CODE->value => $status,
            SeoColumn::IS_ACTIVE->value => in_array(strtolower(trim($dto->is_active)), ['1', 'true', 'yes', 'on'], true),
        ]));
    }

    public function updateRedirect(UpdateSeoRedirectRequest $dto): ?SeoRedirect
    {
        $redirect = $this->redirectRepo->findById($dto->id);
        if (!$redirect instanceof SeoRedirect) {
            return null;
        }

        $cleanSrc = (string) preg_replace('/[\x00-\x1F\x7F]/', '', trim($dto->source_path));
        $cleanTarget = (string) preg_replace('/[\x00-\x1F\x7F]/', '', trim($dto->target_url));
        if ($cleanSrc === '' || $cleanTarget === '') {
            return null;
        }

        $normalizedSrc = '/' . ltrim($cleanSrc, '/');
        $isSafeTarget = (str_starts_with($cleanTarget, '/') && preg_match('#^/[\s/\\\\]#', $cleanTarget) !== 1)
            || preg_match('#^https?://#i', $cleanTarget) === 1;
        if (!$isSafeTarget || $cleanTarget === $normalizedSrc) {
            return null;
        }

        $status = in_array($dto->status_code, [301, 302, 307, 308], true) ? $dto->status_code : 301;

        $redirect->fill([
            SeoColumn::SOURCE_PATH->value => $normalizedSrc,
            SeoColumn::TARGET_URL->value => $cleanTarget,
            SeoColumn::STATUS_CODE->value => $status,
            SeoColumn::IS_ACTIVE->value => in_array(strtolower(trim($dto->is_active)), ['1', 'true', 'yes', 'on'], true),
        ]);

        return $this->redirectRepo->save($redirect);
    }

    public function deleteRedirect(int $id): bool
    {
        return $this->redirectRepo->deleteById($id);
    }

    public function updateSettings(UpdateSeoSettingsRequest $dto): void
    {
        $pairs = [
            SeoSettingKey::TITLE_TEMPLATE->value => $dto->title_template,
            SeoSettingKey::DEFAULT_DESCRIPTION->value => $dto->default_description,
            SeoSettingKey::DEFAULT_KEYWORDS->value => $dto->default_keywords,
            SeoSettingKey::DEFAULT_OG_IMAGE->value => $dto->default_og_image,
            SeoSettingKey::ROBOTS_TXT->value => $dto->robots_txt,
            SeoSettingKey::SITEMAP_CACHE_TTL->value => $dto->sitemap_cache_ttl,
        ];
        foreach ($pairs as $key => $val) {
            if (is_string($val)) {
                $this->settingRepo->upsert($key, $val);
            }
        }
        $this->clearCache();
    }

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

    private function nullableTrim(string $val): ?string
    {
        $trimmed = trim($val);

        return $trimmed !== '' ? $trimmed : null;
    }
}
