<?php

declare(strict_types=1);

namespace App\Assets;

use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\AssetLoaderInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\FileLoaderInterface;
use App\Enums\ConfigKey;
use App\Enums\LangKey;
use App\Exceptions\ConfigException;

final class AssetLoader implements AssetLoaderInterface
{
    private static array $digestCache = [];
    private static array $resolvedPaths = [];
    private array $styles = [];
    private array $scripts = [];
    private array $activeConditions = [];

    public function __construct(
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly FileLoaderInterface $fileLoader = new FileLoader(),
        private readonly ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function registerStyle(
        string $handle,
        string $path,
        array $dependencies = [],
        ?string $version = null,
        ?string $integrity = null,
        ?string $condition = null,
        ?string $extensionNamespace = null,
    ): void {
        $this->styles[$handle] = [
            'handle' => $handle,
            'path' => $path,
            'dependencies' => array_values(array_filter($dependencies, 'is_string')),
            'version' => $version,
            'integrity' => $integrity,
            'condition' => $condition,
            'extension' => $extensionNamespace,
        ];
    }

    public function registerScript(
        string $handle,
        string $path,
        array $dependencies = [],
        ?string $version = null,
        ?string $integrity = null,
        bool $defer = true,
        bool $async = false,
        ?string $condition = null,
        ?string $extensionNamespace = null,
    ): void {
        $this->scripts[$handle] = [
            'handle' => $handle,
            'path' => $path,
            'dependencies' => array_values(array_filter($dependencies, 'is_string')),
            'version' => $version,
            'integrity' => $integrity,
            'defer' => $defer,
            'async' => $async,
            'condition' => $condition,
            'extension' => $extensionNamespace,
        ];
    }

    public function enableCondition(string $condition, bool $enabled = true): void
    {
        if ($enabled) {
            $this->activeConditions[$condition] = true;
        } else {
            unset($this->activeConditions[$condition]);
        }
    }

    public function removeByExtension(string $extensionNamespace): void
    {
        foreach ($this->styles as $handle => $item) {
            if (is_array($item) && ($item['extension'] ?? null) === $extensionNamespace) {
                unset($this->styles[$handle]);
            }
        }
        foreach ($this->scripts as $handle => $item) {
            if (is_array($item) && ($item['extension'] ?? null) === $extensionNamespace) {
                unset($this->scripts[$handle]);
            }
        }
    }

    public function url(string $path, ?string $version = null): string
    {
        $clean = ltrim($path, '/');
        $distPrefix = FileConfig::ASSETS_DIST . '/';
        if (str_starts_with($clean, $distPrefix)) {
            $clean = substr($clean, strlen($distPrefix));
        }
        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $assetsUrl = rtrim($this->config->getString(ConfigKey::ASSETS_URL, FileConfig::ASSETS_URL), '/');
        if (str_starts_with($assetsUrl, '/')) {
            $assetsUrl = $siteUrl . $assetsUrl;
        } elseif ($assetsUrl === $siteUrl) {
            $assetsUrl .= '/' . FileConfig::ASSETS_DIST;
        }
        $base = $assetsUrl . '/' . $clean;
        $ver = $version ?? $this->versionHash($clean);

        return $ver !== null && $ver !== '' ? $base . '?v=' . rawurlencode($ver) : $base;
    }

    public function computeSri(string $relativeDistPath): ?string
    {
        $sri = $this->digestFor($relativeDistPath)['sri'] ?? null;

        return is_string($sri) ? $sri : null;
    }

    public function renderStyles(?string $nonce = null): string
    {
        $ordered = $this->resolveOrder($this->styles);
        $tags = [];
        foreach ($ordered as $item) {
            if (!is_array($item) || !$this->matchesCondition($item['condition'] ?? null)) {
                continue;
            }
            $path = is_string($item['path'] ?? null) ? $item['path'] : '';
            $ver = is_string($item['version'] ?? null) ? $item['version'] : null;
            $href = htmlspecialchars($this->url($path, $ver), ENT_QUOTES, 'UTF-8');
            $attrs = ['rel="stylesheet"', 'href="' . $href . '"'];
            $sri = is_string($item['integrity'] ?? null) && $item['integrity'] !== ''
                ? $item['integrity']
                : $this->computeSri($path);
            if (is_string($sri) && $sri !== '') {
                $attrs[] = 'integrity="' . htmlspecialchars($sri, ENT_QUOTES, 'UTF-8') . '"';
                $attrs[] = 'crossorigin="anonymous"';
            }
            if ($nonce !== null && $nonce !== '') {
                $attrs[] = 'nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"';
            }
            $tags[] = '<link ' . implode(' ', $attrs) . '>';
        }

        return implode("\n", $tags);
    }

    public function renderScripts(?string $nonce = null): string
    {
        $ordered = $this->resolveOrder($this->scripts);
        $tags = [];
        foreach ($ordered as $item) {
            if (!is_array($item) || !$this->matchesCondition($item['condition'] ?? null)) {
                continue;
            }
            $path = is_string($item['path'] ?? null) ? $item['path'] : '';
            $ver = is_string($item['version'] ?? null) ? $item['version'] : null;
            $src = htmlspecialchars($this->url($path, $ver), ENT_QUOTES, 'UTF-8');
            $attrs = ['type="module"', 'src="' . $src . '"'];
            if (($item['defer'] ?? false) === true) {
                $attrs[] = 'defer';
            }
            if (($item['async'] ?? false) === true) {
                $attrs[] = 'async';
            }
            $sri = is_string($item['integrity'] ?? null) && $item['integrity'] !== ''
                ? $item['integrity']
                : $this->computeSri($path);
            if (is_string($sri) && $sri !== '') {
                $attrs[] = 'integrity="' . htmlspecialchars($sri, ENT_QUOTES, 'UTF-8') . '"';
                $attrs[] = 'crossorigin="anonymous"';
            }
            if ($nonce !== null && $nonce !== '') {
                $attrs[] = 'nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"';
            }
            $tags[] = '<script ' . implode(' ', $attrs) . '></script>';
        }

        return implode("\n", $tags);
    }

    private function matchesCondition(mixed $condition): bool
    {
        if (!is_string($condition) || $condition === '') {
            return true;
        }

        return ($this->activeConditions[$condition] ?? false) === true;
    }

    private function resolveOrder(array $items): array
    {
        $resolved = [];
        $visiting = [];

        foreach (array_keys($items) as $handle) {
            if (is_string($handle)) {
                $this->visitNode($handle, $items, $resolved, $visiting);
            }
        }

        return array_values($resolved);
    }

    private function visitNode(string $handle, array $items, array &$resolved, array &$visiting): void
    {
        if (isset($resolved[$handle])) {
            return;
        }
        if (isset($visiting[$handle])) {
            throw new ConfigException(LangKey::ERROR_CONFIG_INVALID, ['asset' => $handle]);
        }
        $item = $items[$handle] ?? null;
        if (!is_array($item)) {
            return;
        }

        $visiting[$handle] = true;
        $deps = is_array($item['dependencies'] ?? null) ? $item['dependencies'] : [];
        foreach ($deps as $dep) {
            if (is_string($dep) && isset($items[$dep])) {
                $this->visitNode($dep, $items, $resolved, $visiting);
            }
        }
        unset($visiting[$handle]);
        $resolved[$handle] = $item;
    }

    private function versionHash(string $cleanPath): ?string
    {
        $ver = $this->digestFor($cleanPath)['ver'] ?? null;

        return is_string($ver) ? $ver : null;
    }

    private function digestFor(string $relativeDistPath): ?array
    {
        $fullPath = $this->resolveAssetFile($relativeDistPath);
        if ($fullPath === null) {
            return null;
        }
        $mtime = is_file($fullPath) ? (int) filemtime($fullPath) : 0;
        $cacheKey = $fullPath . ':' . $mtime;
        if (isset(self::$digestCache[$cacheKey]) && is_array(self::$digestCache[$cacheKey])) {
            return self::$digestCache[$cacheKey];
        }
        $content = $this->fileLoader->readFile($fullPath);

        return self::$digestCache[$cacheKey] = [
            'sri' => 'sha384-' . base64_encode(hash('sha384', $content, true)),
            'ver' => substr(hash('sha256', $content), 0, 10),
        ];
    }

    private function resolveAssetFile(string $relativeDistPath): ?string
    {
        if (array_key_exists($relativeDistPath, self::$resolvedPaths)) {
            $cached = self::$resolvedPaths[$relativeDistPath];

            return is_string($cached) ? $cached : null;
        }
        $clean = ltrim($relativeDistPath, '/');
        $distPrefix = FileConfig::ASSETS_DIST . '/';
        if (str_starts_with($clean, $distPrefix)) {
            $clean = substr($clean, strlen($distPrefix));
        }
        $publicCandidate = $this->fileConfig->path(FileConfig::PUBLIC_ASSETS_DIST, $clean);
        if ($this->fileLoader->exists($publicCandidate)) {
            return self::$resolvedPaths[$relativeDistPath] = $publicCandidate;
        }
        $rootCandidate = $this->fileConfig->path(FileConfig::ASSETS_DIST, $clean);
        if ($this->fileLoader->exists($rootCandidate)) {
            return self::$resolvedPaths[$relativeDistPath] = $rootCandidate;
        }
        $preferredThemes = ($this->activeConditions['admin'] ?? false) === true
            ? [$this->config->getString(ConfigKey::VIEW_ADMIN_THEME, 'admin-default'), $this->config->getString(ConfigKey::VIEW_ACTIVE_THEME, 'default')]
            : [$this->config->getString(ConfigKey::VIEW_ACTIVE_THEME, 'default'), $this->config->getString(ConfigKey::VIEW_ADMIN_THEME, 'admin-default')];
        foreach ($preferredThemes as $themeSlug) {
            $candidate = $this->fileConfig->path(FileConfig::THEMES, trim($themeSlug, '/') . '/' . FileConfig::ASSETS_DIST . '/' . $clean);
            if ($this->fileLoader->exists($candidate)) {
                return self::$resolvedPaths[$relativeDistPath] = $candidate;
            }
        }
        foreach ([FileConfig::THEMES, FileConfig::EXTENSIONS] as $group) {
            $dirs = glob($this->fileConfig->path($group) . '/*/' . FileConfig::ASSETS_DIST . '/' . $clean);
            if (is_array($dirs) && isset($dirs[0]) && $this->fileLoader->exists($dirs[0])) {
                return self::$resolvedPaths[$relativeDistPath] = $dirs[0];
            }
        }

        return self::$resolvedPaths[$relativeDistPath] = null;
    }
}
