<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Assets\AssetLoader;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\AssetLoaderInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\LangKey;
use App\Exceptions\ExtensionException;
use App\I18n\Translator;
use App\View\TwigRenderer;

final class ThemeManager
{
    private string $activeTheme = 'default';
    private string $activeAdminTheme = 'admin-default';
    private array $activeManifest = [];
    private array $activeAdminManifest = [];
    private array $activeComponents = [];
    private string $activeChainHash = '';
    private array $registeredViewDirs = [];
    private array $registeredTransNamespaces = [];
    private array $registeredAssetNamespaces = [];
    private array $registeredAdminViewDirs = [];
    private array $registeredAdminTransNamespaces = [];
    private array $registeredAdminAssetNamespaces = [];

    public function __construct(
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly FileLoaderInterface $fileLoader = new FileLoader(),
        private readonly ManifestValidator $validator = new ManifestValidator(),
        private readonly TwigRenderer $twig = new TwigRenderer(),
        private readonly TranslatorInterface $translator = new Translator(),
        private readonly ComponentManifestValidator $componentValidator = new ComponentManifestValidator(),
        private readonly AssetLoaderInterface $assets = new AssetLoader(),
    ) {}

    public function activate(string $themeSlug): array
    {
        if (preg_match('/^[a-z0-9_-]+$/', $themeSlug) !== 1) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['theme' => $themeSlug]);
        }

        $chain = $this->resolveThemeChain($themeSlug);
        $this->clearRegistered($this->registeredViewDirs, $this->registeredTransNamespaces, $this->registeredAssetNamespaces);

        $orderedViews = [];
        $hashParts = [];

        foreach (array_reverse($chain) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $slug = is_string($item['slug'] ?? null) ? $item['slug'] : '';
            $manifest = is_array($item['manifest'] ?? null) ? $item['manifest'] : [];
            $hashParts[] = $slug . ':' . json_encode($manifest);

            $viewDir = $this->fileConfig->path(FileConfig::THEMES, $slug . '/' . (is_string($manifest['views'] ?? null) ? $manifest['views'] : 'views'));
            if (is_dir($viewDir)) {
                $orderedViews[] = $viewDir;
            }

            $transDir = $this->fileConfig->path(FileConfig::THEMES, $slug . '/' . (is_string($manifest['translations'] ?? null) ? $manifest['translations'] : 'resources/lang'));
            if (is_dir($transDir)) {
                $ns = 'theme.' . $slug;
                $this->translator->registerNamespace($ns, $transDir);
                $this->registeredTransNamespaces[] = $ns;
            }

            $this->registerThemeAssets($slug, $manifest);
        }

        foreach ($orderedViews as $viewDir) {
            $this->twig->addPath($viewDir, prepend: true);
            $this->registeredViewDirs[] = $viewDir;
        }

        $this->activeComponents = $this->mergeChainComponents($chain);
        $this->activeChainHash = hash('sha256', implode('|', $hashParts));

        $primary = is_array($chain[0] ?? null) ? $chain[0] : [];
        $this->activeTheme = $themeSlug;
        $this->activeManifest = is_array($primary['manifest'] ?? null) ? $primary['manifest'] : [];
        if ($this->registeredAdminViewDirs !== [] && $this->activeAdminTheme !== '') {
            $this->activateAdmin($this->activeAdminTheme);
        }

        return $this->activeManifest;
    }

    public function activateAdmin(string $themeSlug = 'admin-default'): array
    {
        if (preg_match('/^[a-z0-9_-]+$/', $themeSlug) !== 1) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['theme' => $themeSlug]);
        }

        $chain = $this->resolveThemeChain($themeSlug);
        $this->clearRegistered($this->registeredAdminViewDirs, $this->registeredAdminTransNamespaces, $this->registeredAdminAssetNamespaces);

        foreach (array_reverse($chain) as $item) {
            $slug = is_array($item) && is_string($item['slug'] ?? null) ? $item['slug'] : '';
            $manifest = is_array($item) && is_array($item['manifest'] ?? null) ? $item['manifest'] : [];
            if ($slug === '' || $slug === $this->activeTheme) {
                continue;
            }
            $viewDir = $this->fileConfig->path(FileConfig::THEMES, $slug . '/' . (is_string($manifest['views'] ?? null) ? $manifest['views'] : 'views'));
            if (is_dir($viewDir)) {
                $this->twig->addPath($viewDir, prepend: true);
                $this->registeredAdminViewDirs[] = $viewDir;
            }
            $transDir = $this->fileConfig->path(FileConfig::THEMES, $slug . '/' . (is_string($manifest['translations'] ?? null) ? $manifest['translations'] : 'resources/lang'));
            if (is_dir($transDir)) {
                $ns = 'theme.' . $slug;
                $this->translator->registerNamespace($ns, $transDir);
                $this->registeredAdminTransNamespaces[] = $ns;
            }
            $this->registerThemeAssets($slug, $manifest, isAdmin: true);
        }

        $primary = is_array($chain[0] ?? null) ? $chain[0] : [];
        $this->activeAdminTheme = $themeSlug;

        return $this->activeAdminManifest = is_array($primary['manifest'] ?? null) ? $primary['manifest'] : [];
    }

    public function activeTheme(): string
    {
        return $this->activeTheme;
    }

    public function activeAdminTheme(): string
    {
        return $this->activeAdminTheme;
    }

    public function activeAdminManifest(): array
    {
        return $this->activeAdminManifest;
    }

    public function discoverThemes(): array
    {
        $root = $this->fileConfig->path(FileConfig::THEMES);
        $dirs = is_dir($root) ? glob($root . '/*/theme.json') : [];
        $themes = [];
        foreach (is_array($dirs) ? $dirs : [] as $manifestFile) {
            $slug = basename(dirname($manifestFile));
            $themes[$slug] = $this->fileLoader->loadJson($manifestFile);
        }

        return $themes;
    }

    public function activeManifest(): array
    {
        return $this->activeManifest;
    }

    public function activeComponents(): array
    {
        return $this->activeComponents;
    }

    public function activeChainSignature(): string
    {
        $hash = $this->activeChainHash !== '' ? substr($this->activeChainHash, 0, 16) : 'none';

        return $this->activeTheme . '.' . $hash;
    }

    private function registerThemeAssets(string $slug, array $manifest, bool $isAdmin = false): void
    {
        $assets = is_array($manifest['assets'] ?? null) ? $manifest['assets'] : [];
        $assetNs = 'theme.' . $slug;
        $condition = $isAdmin ? 'admin' : null;
        if ($isAdmin) {
            $this->registeredAdminAssetNamespaces[] = $assetNs;
        } else {
            $this->registeredAssetNamespaces[] = $assetNs;
        }

        $prevStyle = null;
        foreach (is_array($assets['css'] ?? null) ? $assets['css'] : [] as $idx => $cssPath) {
            if (is_string($cssPath) && $cssPath !== '') {
                $handle = 'theme-' . $slug . '-css-' . $idx;
                $this->assets->registerStyle($handle, $cssPath, $prevStyle !== null ? [$prevStyle] : [], condition: $condition, extensionNamespace: $assetNs);
                $prevStyle = $handle;
            }
        }

        $prevScript = null;
        foreach (is_array($assets['js'] ?? null) ? $assets['js'] : [] as $idx => $jsPath) {
            if (is_string($jsPath) && $jsPath !== '') {
                $handle = 'theme-' . $slug . '-js-' . $idx;
                $this->assets->registerScript($handle, $jsPath, $prevScript !== null ? [$prevScript] : [], condition: $condition, extensionNamespace: $assetNs);
                $prevScript = $handle;
            }
        }

        foreach (is_array($assets['preloads'] ?? null) ? $assets['preloads'] : [] as $p) {
            if (is_array($p) && is_string($p['path'] ?? null)) {
                $this->assets->registerPreload(
                    $p['path'],
                    is_string($p['as'] ?? null) ? $p['as'] : 'font',
                    is_string($p['type'] ?? null) ? $p['type'] : null,
                    (bool) ($p['crossorigin'] ?? true),
                );
            }
        }
    }

    private function clearRegistered(array &$views, array &$trans, array &$assets): void
    {
        foreach ($views as $dir) {
            is_string($dir) ? $this->twig->removePath($dir) : null;
        }
        foreach ($trans as $ns) {
            is_string($ns) ? $this->translator->unregisterNamespace($ns) : null;
        }
        foreach ($assets as $assetNs) {
            is_string($assetNs) ? $this->assets->removeByExtension($assetNs) : null;
        }
        $views = [];
        $trans = [];
        $assets = [];
    }

    private function mergeChainComponents(array $chain): array
    {
        $merged = [];
        foreach (array_reverse($chain) as $item) {
            $slug = is_array($item) && is_string($item['slug'] ?? null) ? $item['slug'] : '';
            $manifest = is_array($item) && is_array($item['manifest'] ?? null) ? $item['manifest'] : [];
            $rawComponents = is_array($manifest['components'] ?? null) ? $manifest['components'] : [];
            if ($rawComponents === []) {
                continue;
            }

            $definitions = $this->componentValidator->validateComponents(
                $rawComponents,
                $this->registeredViewDirs,
                $this->translator,
                array_keys($merged),
                'theme.' . $slug,
            );
            foreach ($definitions as $definition) {
                if ($definition instanceof ComponentDefinition) {
                    $merged[$definition->name] = $definition;
                }
            }
        }

        return $merged;
    }

    private function resolveThemeChain(string $themeSlug, array $visited = []): array
    {
        if (in_array($themeSlug, $visited, true)) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_DEPENDENCY, parameters: ['theme' => $themeSlug]);
        }

        $visited[] = $themeSlug;
        $manifest = $this->fileLoader->loadJson($this->fileConfig->path(FileConfig::THEMES, $themeSlug . '/theme.json'));

        $parentChain = [];
        $parent = $manifest['parent'] ?? null;
        if (is_string($parent) && $parent !== '') {
            if (preg_match('/^[a-z0-9_-]+$/', $parent) !== 1) {
                throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['theme' => $parent]);
            }
            $parentChain = $this->resolveThemeChain($parent, $visited);
        }

        $this->validator->validateTheme($manifest, knownComponentNames: $this->extractChainComponentNames($parentChain));

        return array_merge([['slug' => $themeSlug, 'manifest' => $manifest]], $parentChain);
    }

    private function extractChainComponentNames(array $chain): array
    {
        $names = [];
        foreach ($chain as $item) {
            $manifest = is_array($item) && is_array($item['manifest'] ?? null) ? $item['manifest'] : [];
            foreach (is_array($manifest['components'] ?? null) ? $manifest['components'] : [] as $comp) {
                if (is_array($comp) && is_string($comp['name'] ?? null) && $comp['name'] !== '') {
                    $names[] = $comp['name'];
                }
            }
        }

        return $names;
    }
}
