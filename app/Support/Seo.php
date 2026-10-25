<?php

declare(strict_types=1);

namespace App\Support;

use App\Config\ConfigRepository;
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
    private string $canonical = '';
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

    public function setCanonical(string $url): self
    {
        $this->canonical = $this->sanitizer->sanitizeUrl($url);

        return $this;
    }

    public function setRouteAlternates(RouteName $route, array $params = []): self
    {
        $defaultSiteUrl = $this->config->getString(ConfigKey::APP_URL, \App\Config\FileConfig::SITE_URL);
        $baseUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $defaultSiteUrl), '/');
        $this->alternates = [];

        foreach ($this->config->supportedLocales() as $locale) {
            if ($locale instanceof Locale) {
                $path = $this->router->url($route, $params, $locale);
                $this->alternates[$locale->value] = $baseUrl . $path;
            }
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

    public function renderMetaTags(): string
    {
        $tags = [];
        if ($this->title !== '') {
            $escapedTitle = $this->sanitizer->escapeHtml($this->title);
            $tags[] = '<title>' . $escapedTitle . '</title>';
            $tags[] = '<meta property="og:title" content="' . $this->sanitizer->escapeAttribute($this->title) . '">';
        }

        if ($this->description !== '') {
            $escapedDesc = $this->sanitizer->escapeAttribute($this->description);
            $tags[] = '<meta name="description" content="' . $escapedDesc . '">';
            $tags[] = '<meta property="og:description" content="' . $escapedDesc . '">';
        }

        if ($this->canonical !== '') {
            $tags[] = '<link rel="canonical" href="' . $this->canonical . '">';
        }

        foreach ($this->alternates as $lang => $href) {
            if (is_string($lang) && is_string($href)) {
                $tags[] = '<link rel="alternate" hreflang="'
                    . $this->sanitizer->escapeAttribute($lang)
                    . '" href="' . $this->sanitizer->sanitizeUrl($href) . '">';
            }
        }

        return implode("\n", $tags);
    }

    public function sitemapEntries(): array
    {
        return $this->sitemap;
    }
}
