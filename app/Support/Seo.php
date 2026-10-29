<?php

declare(strict_types=1);

namespace App\Support;

use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Contracts\ConfigInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\SeoInterface;
use App\Enums\ConfigKey;
use App\Enums\Locale;
use App\Enums\RouteName;
use App\Http\Routing\Router;

final class Seo implements SeoInterface
{
    private string $title = '';
    private string $description = '';
    private string $keywords = '';
    private string $canonical = '';
    private string $robots = '';
    private array $og = [];
    private array $twitter = [];
    private ?string $prevUrl = null;
    private ?string $nextUrl = null;
    private array $schemas = [];
    private array $alternates = [];
    private array $sitemap = [];

    public function __construct(
        private readonly ConfigInterface $config = new ConfigRepository(),
        private readonly RouterInterface $router = new Router(),
        private readonly SanitizerInterface $sanitizer = new Sanitizer(),
    ) {}

    public function setTitle(string $title): self
    {
        $this->title = $this->sanitizer->cleanText($title);

        return $this;
    }

    public function setDescription(string $description): self
    {
        $this->description = $this->sanitizer->cleanText($description);

        return $this;
    }

    public function setKeywords(string $keywords): self
    {
        $this->keywords = $this->sanitizer->cleanText($keywords);

        return $this;
    }

    public function setCanonical(string $url): self
    {
        $this->canonical = $this->sanitizer->sanitizeUrl($url);

        return $this;
    }

    public function setRobots(string $directives): self
    {
        $this->robots = $this->sanitizer->cleanText($directives);

        return $this;
    }

    public function setOpenGraph(string $type, ?string $imageUrl = null, ?string $siteName = null, ?string $locale = null): self
    {
        $this->og = [
            'type' => $this->sanitizer->cleanText($type),
            'image' => $imageUrl !== null && $imageUrl !== '' ? $this->sanitizer->sanitizeUrl($imageUrl) : null,
            'site_name' => $siteName !== null && $siteName !== '' ? $this->sanitizer->cleanText($siteName) : null,
            'locale' => $locale !== null && $locale !== '' ? $this->sanitizer->cleanText($locale) : null,
        ];

        return $this;
    }

    public function setTwitterCard(string $cardType = 'summary_large_image', ?string $imageUrl = null): self
    {
        $this->twitter = [
            'card' => $this->sanitizer->cleanText($cardType),
            'image' => $imageUrl !== null && $imageUrl !== '' ? $this->sanitizer->sanitizeUrl($imageUrl) : null,
        ];

        return $this;
    }

    public function setPaginationLinks(?string $prevUrl, ?string $nextUrl): self
    {
        $this->prevUrl = $prevUrl !== null && $prevUrl !== '' ? $this->sanitizer->sanitizeUrl($prevUrl) : null;
        $this->nextUrl = $nextUrl !== null && $nextUrl !== '' ? $this->sanitizer->sanitizeUrl($nextUrl) : null;

        return $this;
    }

    public function addSchemaGraph(array $schemaNode): self
    {
        if ($schemaNode !== []) {
            $this->schemas[] = $schemaNode;
        }

        return $this;
    }

    public function setRouteAlternates(RouteName|string $route, array $params = []): self
    {
        $defaultSiteUrl = $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL);
        $baseUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $defaultSiteUrl), '/');
        $this->alternates = [];
        $defaultLocale = $this->config->defaultLocale();

        foreach ($this->config->supportedLocales() as $locale) {
            if ($locale instanceof Locale) {
                $path = $this->router->url($route, $params, $locale);
                $this->alternates[$locale->value] = $baseUrl . $path;
            }
        }

        if (isset($this->alternates[$defaultLocale->value])) {
            $this->alternates['x-default'] = $this->alternates[$defaultLocale->value];
        }

        return $this;
    }

    public function addSitemapEntry(string $loc, string $lastMod): self
    {
        $safeLoc = $this->sanitizer->sanitizeUrl($loc);
        if ($safeLoc !== '') {
            $this->sitemap[] = [
                'loc' => $safeLoc,
                'lastmod' => $this->sanitizer->cleanText($lastMod),
            ];
        }

        return $this;
    }

    public function renderMetaTags(?string $nonce = null, bool $includeTitle = true): string
    {
        $tags = [];
        if ($this->title !== '') {
            $attrTitle = $this->sanitizer->escapeAttribute($this->title);
            if ($includeTitle) {
                $tags[] = '<title>' . $this->sanitizer->escapeHtml($this->title) . '</title>';
            }
            $tags[] = '<meta property="og:title" content="' . $attrTitle . '">';
            $tags[] = '<meta name="twitter:title" content="' . $attrTitle . '">';
        }

        if ($this->description !== '') {
            $escapedDesc = $this->sanitizer->escapeAttribute($this->description);
            $tags[] = '<meta name="description" content="' . $escapedDesc . '">';
            $tags[] = '<meta property="og:description" content="' . $escapedDesc . '">';
            $tags[] = '<meta name="twitter:description" content="' . $escapedDesc . '">';
        }

        if ($this->keywords !== '') {
            $tags[] = '<meta name="keywords" content="' . $this->sanitizer->escapeAttribute($this->keywords) . '">';
        }

        if ($this->robots !== '') {
            $tags[] = '<meta name="robots" content="' . $this->sanitizer->escapeAttribute($this->robots) . '">';
        }

        if ($this->canonical !== '') {
            $tags[] = '<link rel="canonical" href="' . $this->canonical . '">';
            $tags[] = '<meta property="og:url" content="' . $this->canonical . '">';
        }

        if ($this->prevUrl !== null) {
            $tags[] = '<link rel="prev" href="' . $this->prevUrl . '">';
        }

        if ($this->nextUrl !== null) {
            $tags[] = '<link rel="next" href="' . $this->nextUrl . '">';
        }

        foreach ($this->alternates as $lang => $href) {
            if (is_string($lang) && is_string($href)) {
                $tags[] = '<link rel="alternate" hreflang="'
                    . $this->sanitizer->escapeAttribute($lang)
                    . '" href="' . $this->sanitizer->sanitizeUrl($href) . '">';
            }
        }

        $ogType = is_string($this->og['type'] ?? null) && $this->og['type'] !== '' ? $this->og['type'] : ($this->title !== '' ? 'website' : '');
        if ($ogType !== '') {
            $tags[] = '<meta property="og:type" content="' . $this->sanitizer->escapeAttribute($ogType) . '">';
        }
        $ogImage = $this->og['image'] ?? null;
        if (is_string($ogImage) && $ogImage !== '') {
            $tags[] = '<meta property="og:image" content="' . $this->sanitizer->escapeAttribute($ogImage) . '">';
        }
        $ogSiteName = $this->og['site_name'] ?? null;
        if (is_string($ogSiteName) && $ogSiteName !== '') {
            $tags[] = '<meta property="og:site_name" content="' . $this->sanitizer->escapeAttribute($ogSiteName) . '">';
        }
        $ogLocale = $this->og['locale'] ?? null;
        if (is_string($ogLocale) && $ogLocale !== '') {
            $tags[] = '<meta property="og:locale" content="' . $this->sanitizer->escapeAttribute($ogLocale) . '">';
        }

        $twCard = is_string($this->twitter['card'] ?? null) && $this->twitter['card'] !== ''
            ? $this->twitter['card']
            : (is_string($ogImage) && $ogImage !== '' ? 'summary_large_image' : 'summary');
        $tags[] = '<meta name="twitter:card" content="' . $this->sanitizer->escapeAttribute($twCard) . '">';
        $twImage = is_string($this->twitter['image'] ?? null) && $this->twitter['image'] !== ''
            ? $this->twitter['image']
            : (is_string($ogImage) && $ogImage !== '' ? $ogImage : null);
        if ($twImage !== null) {
            $tags[] = '<meta name="twitter:image" content="' . $this->sanitizer->escapeAttribute($twImage) . '">';
        }

        return implode("\n", $tags);
    }

    public function renderJsonLd(?string $nonce = null): string
    {
        if ($this->schemas === []) {
            return '';
        }

        $graph = [
            '@context' => 'https://schema.org',
            '@graph' => $this->schemas,
        ];

        $json = json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            return '';
        }

        $nonceAttr = $nonce !== null && $nonce !== '' ? ' nonce="' . $this->sanitizer->escapeAttribute($nonce) . '"' : '';

        return '<script type="application/ld+json"' . $nonceAttr . '>' . $json . '</script>';
    }

    public function renderAll(?string $nonce = null, bool $includeTitle = true): string
    {
        $meta = $this->renderMetaTags($nonce, $includeTitle);
        $jsonLd = $this->renderJsonLd($nonce);

        if ($meta !== '' && $jsonLd !== '') {
            return $meta . "\n" . $jsonLd;
        }

        return $meta !== '' ? $meta : $jsonLd;
    }

    public function sitemapEntries(): array
    {
        return $this->sitemap;
    }
}
