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
use App\Enums\Environment;
use App\Enums\LangKey;
use App\Exceptions\ConfigException;

final class AssetLoader implements AssetLoaderInterface
{
    private static array $digestCache = [];
    private static array $resolvedPaths = [];
    private static int $diskMtime = 0;
    private static bool $diskDirty = false;
    private array $styles = [];
    private array $scripts = [];
    private array $preloads = [];
    private array $activeConditions = [];

    public function __construct(
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly FileLoaderInterface $fileLoader = new FileLoader(),
        private readonly ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function registerStyle(string $handle, string $path, array $dependencies = [], ?string $version = null, ?string $integrity = null, ?string $condition = null, ?string $extensionNamespace = null): void
    {
        $this->styles[$handle] = ['handle' => $handle, 'path' => $path, 'dependencies' => array_values(array_filter($dependencies, 'is_string')), 'version' => $version, 'integrity' => $integrity, 'condition' => $condition, 'extension' => $extensionNamespace];
    }

    public function registerScript(string $handle, string $path, array $dependencies = [], ?string $version = null, ?string $integrity = null, bool $defer = true, bool $async = false, ?string $condition = null, ?string $extensionNamespace = null): void
    {
        $this->scripts[$handle] = ['handle' => $handle, 'path' => $path, 'dependencies' => array_values(array_filter($dependencies, 'is_string')), 'version' => $version, 'integrity' => $integrity, 'defer' => $defer, 'async' => $async, 'condition' => $condition, 'extension' => $extensionNamespace];
    }

    public function registerPreload(string $path, string $as = 'font', ?string $type = null, bool $crossorigin = true): void
    {
        $this->preloads[$path] = ['path' => $path, 'as' => $as, 'type' => $type, 'crossorigin' => $crossorigin];
    }

    public function enableCondition(string $condition, bool $enabled = true): void
    {
        $this->activeConditions[$condition] = $enabled;
    }

    public function removeByExtension(string $extensionNamespace): void
    {
        $filter = static fn(mixed $item): bool => !is_array($item) || ($item['extension'] ?? null) !== $extensionNamespace;
        $this->styles = array_filter($this->styles, $filter);
        $this->scripts = array_filter($this->scripts, $filter);
    }

    public function url(string $path, ?string $version = null): string
    {
        $clean = $this->stripDistPrefix(ltrim($path, '/'));
        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $assetsUrl = rtrim($this->config->getString(ConfigKey::ASSETS_URL, FileConfig::ASSETS_URL), '/');
        $assetsUrl = str_starts_with($assetsUrl, '/') ? ($siteUrl . $assetsUrl) : ($assetsUrl === $siteUrl ? ($assetsUrl . '/' . FileConfig::ASSETS_DIST) : $assetsUrl);
        $ver = $version ?? $this->versionHash($clean);

        return $ver !== null && $ver !== '' ? $assetsUrl . '/' . $clean . '?v=' . rawurlencode($ver) : $assetsUrl . '/' . $clean;
    }

    public function computeSri(string $relativeDistPath): ?string
    {
        return is_string($sri = $this->digestFor($relativeDistPath)['sri'] ?? null) ? $sri : null;
    }

    public function renderPreloads(?string $nonce = null): string
    {
        $tags = [];
        foreach ($this->preloads as $item) {
            if (!is_array($item)) {
                continue;
            }
            $as = is_string($item['as'] ?? null) ? $item['as'] : 'font';
            $type = is_string($item['type'] ?? null) && $item['type'] !== '' ? ' type="' . htmlspecialchars($item['type'], ENT_QUOTES, 'UTF-8') . '"' : '';
            $cross = ($item['crossorigin'] ?? false) === true ? ' crossorigin="anonymous"' : '';
            $rel = $as === 'script' ? 'modulepreload' : 'preload';
            $asAttr = $as !== 'script' ? ' as="' . htmlspecialchars($as, ENT_QUOTES, 'UTF-8') . '"' : '';
            $nonceAttr = $nonce !== null && $nonce !== '' ? ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"' : '';
            $rawPath = is_string($item['path'] ?? null) ? $item['path'] : '';
            $href = $this->url($rawPath, $as === 'font' ? '' : null);
            $tags[] = '<link rel="' . $rel . '" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"' . $asAttr . $type . $cross . $nonceAttr . '>';
        }

        return implode("\n", $tags);
    }

    public function renderStyles(?string $nonce = null): string
    {
        if ($this->shouldUseBundle() && ($file = $this->resolveBundleFile(FileConfig::BUNDLE_ADMIN_CSS, FileConfig::BUNDLE_APP_CSS, FileConfig::BUNDLE_THEME_CSS)) !== null) {
            return '<link rel="stylesheet" href="' . htmlspecialchars($this->url($file), ENT_QUOTES, 'UTF-8') . '"' . $this->securityAttrs([], $file, $nonce) . '>';
        }

        $tags = [];
        foreach ($this->resolveOrder($this->styles) as $item) {
            if (is_array($item) && $this->matchesCondition($item['condition'] ?? null)) {
                $path = is_string($item['path'] ?? null) ? $item['path'] : '';
                $tags[] = '<link rel="stylesheet" href="' . htmlspecialchars($this->url($path, is_string($item['version'] ?? null) ? $item['version'] : null), ENT_QUOTES, 'UTF-8') . '"' . $this->securityAttrs($item, $path, $nonce) . '>';
            }
        }

        return implode("\n", $tags);
    }

    public function renderScripts(?string $nonce = null): string
    {
        if ($this->shouldUseBundle() && ($file = $this->resolveBundleFile(FileConfig::BUNDLE_ADMIN_JS, FileConfig::BUNDLE_APP_JS, FileConfig::BUNDLE_THEME_JS)) !== null) {
            return '<script type="module" src="' . htmlspecialchars($this->url($file), ENT_QUOTES, 'UTF-8') . '" defer' . $this->securityAttrs([], $file, $nonce) . '></script>';
        }

        $tags = ['<script type="module" src="' . htmlspecialchars($this->url('loader.js'), ENT_QUOTES, 'UTF-8') . '" defer' . ($nonce !== null && $nonce !== '' ? ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"' : '') . '></script>'];
        foreach ($this->resolveOrder($this->scripts) as $item) {
            if (is_array($item) && $this->matchesCondition($item['condition'] ?? null)) {
                $path = is_string($item['path'] ?? null) ? $item['path'] : '';
                $flags = (($item['defer'] ?? false) === true ? ' defer' : '') . (($item['async'] ?? false) === true ? ' async' : '');
                $tags[] = '<script type="module" src="' . htmlspecialchars($this->url($path, is_string($item['version'] ?? null) ? $item['version'] : null), ENT_QUOTES, 'UTF-8') . '"' . $flags . $this->securityAttrs($item, $path, $nonce) . '></script>';
            }
        }

        return implode("\n", $tags);
    }

    private function securityAttrs(array $item, string $path, ?string $nonce): string
    {
        $out = '';
        $sri = is_string($item['integrity'] ?? null) && $item['integrity'] !== '' ? $item['integrity'] : $this->computeSri($path);
        if (is_string($sri) && $sri !== '') {
            $out .= ' integrity="' . htmlspecialchars($sri, ENT_QUOTES, 'UTF-8') . '" crossorigin="anonymous"';
        }
        if ($nonce !== null && $nonce !== '') {
            $out .= ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"';
        }

        return $out;
    }

    private function shouldUseBundle(): bool
    {
        return $this->config->environment() !== Environment::TESTING && $this->config->getBool(ConfigKey::ASSETS_BUNDLE, true);
    }

    private function resolveBundleFile(string $admin, string $app, ?string $fallback): ?string
    {
        $isAdmin = ($this->activeConditions['admin'] ?? false) === true;
        $file = $isAdmin ? $admin : $app;
        if ($this->resolveAssetFile($file) !== null) {
            return $file;
        }

        return !$isAdmin && $fallback !== null && $this->resolveAssetFile($fallback) !== null ? $fallback : null;
    }

    private function matchesCondition(mixed $condition): bool
    {
        return !is_string($condition) || $condition === '' || ($this->activeConditions[$condition] ?? false) === true;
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
        foreach (is_array($item['dependencies'] ?? null) ? $item['dependencies'] : [] as $dep) {
            if (is_string($dep) && isset($items[$dep])) {
                $this->visitNode($dep, $items, $resolved, $visiting);
            }
        }
        unset($visiting[$handle]);
        $resolved[$handle] = $item;
    }

    private function versionHash(string $cleanPath): ?string
    {
        return is_string($ver = $this->digestFor($cleanPath)['ver'] ?? null) ? $ver : null;
    }

    private function digestFor(string $relativeDistPath): ?array
    {
        $useDisk = $this->config->environment() !== Environment::TESTING && $this->fileLoader instanceof FileLoader && $this->fileConfig->root() === FileConfig::rootPath();
        if ($useDisk) {
            $this->loadDiskCache();
        }
        $fullPath = $this->resolveAssetFile($relativeDistPath);
        if ($fullPath === null) {
            return null;
        }
        $cacheKey = $useDisk ? $fullPath : $fullPath . ':' . (is_file($fullPath) ? (int) filemtime($fullPath) : 0);
        if (isset(self::$digestCache[$cacheKey]) && is_array(self::$digestCache[$cacheKey])) {
            return self::$digestCache[$cacheKey];
        }
        $content = $this->fileLoader->readFile($fullPath);
        $entry = ['sri' => 'sha384-' . base64_encode(hash('sha384', $content, true)), 'ver' => substr(hash('sha256', $content), 0, 10)];
        self::$digestCache[$cacheKey] = $entry;
        if ($useDisk) {
            $this->saveDiskCache();
        }

        return $entry;
    }

    private function loadDiskCache(): void
    {
        $file = $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'asset_digests.json');
        $mtime = is_file($file) ? (int) filemtime($file) : 0;
        if ($mtime === 0 || $mtime === self::$diskMtime || (time() - $mtime) >= 3600) {
            return;
        }
        self::$diskMtime = $mtime;
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded)) {
            self::$digestCache = is_array($decoded['digests'] ?? null) ? $decoded['digests'] : [];
            self::$resolvedPaths = is_array($decoded['paths'] ?? null) ? $decoded['paths'] : [];
        }
    }

    private function saveDiskCache(): void
    {
        if (self::$diskDirty) {
            return;
        }
        self::$diskDirty = true;
        $file = $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'asset_digests.json');
        register_shutdown_function(static function () use ($file): void {
            if (!is_dir($dir = dirname($file))) {
                mkdir($dir, 0775, true);
            }
            file_put_contents($file, (string) json_encode(['digests' => self::$digestCache, 'paths' => self::$resolvedPaths]), LOCK_EX);
        });
    }

    private function stripDistPrefix(string $clean): string
    {
        $distPrefix = FileConfig::ASSETS_DIST . '/';

        return str_starts_with($clean, $distPrefix) ? substr($clean, strlen($distPrefix)) : $clean;
    }

    private function resolveAssetFile(string $relativeDistPath): ?string
    {
        if (array_key_exists($relativeDistPath, self::$resolvedPaths)) {
            return is_string(self::$resolvedPaths[$relativeDistPath]) ? self::$resolvedPaths[$relativeDistPath] : null;
        }
        $clean = $this->stripDistPrefix(ltrim($relativeDistPath, '/'));
        foreach ([FileConfig::PUBLIC_ASSETS_DIST, FileConfig::ASSETS_DIST] as $baseDir) {
            $candidate = $this->fileConfig->path($baseDir, $clean);
            if ($this->fileLoader->exists($candidate)) {
                return self::$resolvedPaths[$relativeDistPath] = $candidate;
            }
        }
        $isAdmin = ($this->activeConditions['admin'] ?? false) === true;
        $primary = $this->config->getString($isAdmin ? ConfigKey::VIEW_ADMIN_THEME : ConfigKey::VIEW_ACTIVE_THEME, $isAdmin ? 'admin-default' : 'default');
        $fallback = $this->config->getString($isAdmin ? ConfigKey::VIEW_ACTIVE_THEME : ConfigKey::VIEW_ADMIN_THEME, $isAdmin ? 'default' : 'admin-default');
        foreach ([$primary, $fallback] as $themeSlug) {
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
