<?php

declare(strict_types=1);

namespace App\Cache;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\CacheStoreInterface;
use App\Contracts\CacheWarmerInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Extensions\ExtensionRegistrar;
use App\Http\Routing\RouteDefinition;
use App\Http\Routing\Router;
use App\I18n\Translator;

final readonly class CacheOptimizer implements CacheWarmerInterface
{
    private const array ARTIFACT_FILES = [
        'file_loader.json',
        'asset_digests.json',
        'i18n_catalogs.json',
        'component_manifests.json',
        'twig_map.json',
        'twig_freshness.json',
        'routes.json',
    ];

    public function __construct(
        private FileConfig $fileConfig = new FileConfig(),
        private FileLoaderInterface $fileLoader = new FileLoader(),
        private TranslatorInterface $translator = new Translator(),
        private RouterInterface $router = new Router(),
        private CacheStoreInterface $cache = new FileCache(),
        private ?ExtensionRegistrar $registrar = null,
        private ?HookDispatcherInterface $hooks = null,
    ) {}

    public function warmup(): array
    {
        $cacheDir = $this->fileConfig->path(FileConfig::STORAGE_CACHE);
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0775, true);
        }

        $fileMap = $this->warmupFileLoader();
        $this->writeJson($cacheDir . '/file_loader.json', $fileMap);

        $assetMap = $this->warmupAssets();
        $this->writeJson($cacheDir . '/asset_digests.json', $assetMap);

        $i18nMap = $this->warmupTranslations();
        $this->writeJson($cacheDir . '/i18n_catalogs.json', $i18nMap);

        $componentMap = $this->warmupComponents();
        $this->writeJson($cacheDir . '/component_manifests.json', $componentMap);

        $twigMap = $this->warmupTwigMap();
        $this->writeJson($cacheDir . '/twig_map.json', $twigMap);

        $routeMap = $this->warmupRoutes();
        $this->writeJson($cacheDir . '/routes.json', $routeMap);

        $this->cache->clear();
        if ($this->hooks !== null) {
            $this->hooks->dispatch('cache.clear', []);
        }

        $artifacts = self::ARTIFACT_FILES;
        if ($this->hooks !== null) {
            $warmed = $this->hooks->filter('cache.warmup', []);
            if (is_array($warmed)) {
                foreach ($warmed as $item) {
                    if (is_string($item) && $item !== '' && !in_array($item, $artifacts, true)) {
                        $artifacts[] = $item;
                    }
                }
            }
        }

        return $artifacts;
    }

    public function clear(): void
    {
        $cacheDir = $this->fileConfig->path(FileConfig::STORAGE_CACHE);
        foreach (self::ARTIFACT_FILES as $file) {
            $path = $cacheDir . '/' . $file;
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->cache->clear();
        if ($this->hooks !== null) {
            $this->hooks->dispatch('cache.clear', []);
        }
    }

    private function warmupFileLoader(): array
    {
        $safe = [];
        $exists = [];
        $json = [];

        $extDirs = glob($this->fileConfig->path(FileConfig::EXTENSIONS) . '/*/extension.json') ?: [];
        $themeDirs = glob($this->fileConfig->path(FileConfig::THEMES) . '/*/theme.json') ?: [];
        foreach (array_merge($extDirs, $themeDirs) as $manifestPath) {
            if (!is_file($manifestPath)) {
                continue;
            }
            $real = realpath($manifestPath);
            if (is_string($real)) {
                $safe[$manifestPath] = $real;
                $exists[$manifestPath] = true;
                $json[$manifestPath] = $this->fileLoader->loadJson($manifestPath);
            }
        }

        $phpFiles = array_merge(
            glob($this->fileConfig->path(FileConfig::CONFIG) . '/*.php') ?: [],
            glob($this->fileConfig->path(FileConfig::LANG) . '/*/*.php') ?: [],
            glob($this->fileConfig->path(FileConfig::THEMES) . '/*/resources/lang/*/*.php') ?: [],
            glob($this->fileConfig->path(FileConfig::EXTENSIONS) . '/*/resources/lang/*/*.php') ?: [],
            glob($this->fileConfig->path(FileConfig::EXTENSIONS) . '/*/src/*.php') ?: [],
            glob($this->fileConfig->path(FileConfig::EXTENSIONS) . '/*/src/*/*.php') ?: [],
        );
        foreach ($phpFiles as $phpPath) {
            if (is_file($phpPath) && is_string($real = realpath($phpPath))) {
                $safe[$phpPath] = $real;
                $exists[$phpPath] = true;
            }
        }

        return ['safe' => $safe, 'exists' => $exists, 'json' => $json];
    }

    private function warmupAssets(): array
    {
        $digests = [];
        $paths = [];
        $distDir = $this->fileConfig->path(FileConfig::PUBLIC_ASSETS_DIST);
        $files = array_merge(
            glob($distDir . '/*.css') ?: [],
            glob($distDir . '/*.js') ?: [],
            glob($distDir . '/modules/*.js') ?: [],
        );

        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $rel = substr($file, strlen($distDir) + 1);
            $content = $this->fileLoader->readFile($file);
            $paths[$rel] = $file;
            $digests[$file] = [
                'sri' => 'sha384-' . base64_encode(hash('sha384', $content, true)),
                'ver' => substr(hash('sha256', $content), 0, 10),
            ];
        }

        return ['digests' => $digests, 'paths' => $paths];
    }

    private function warmupTranslations(): array
    {
        $catalogs = [];
        foreach (Locale::cases() as $locale) {
            $resolved = [];
            foreach (LangKey::cases() as $key) {
                $resolved[$key->value] = $this->translator->get($key, [], $locale);
            }
            $catalogs['core::' . $locale->value] = $resolved;
        }

        return $catalogs;
    }

    private function warmupComponents(): array
    {
        $manifests = [];
        $extEntries = $this->registrar !== null ? $this->registrar->discoverManifests() : [];
        foreach ($extEntries as $slug => $manifest) {
            if (is_string($slug) && is_array($manifest) && isset($manifest['components']) && is_array($manifest['components'])) {
                $manifests[$slug] = $manifest['components'];
            }
        }

        return $manifests;
    }

    private function warmupTwigMap(): array
    {
        $map = [];
        $viewsRoot = $this->fileConfig->path(FileConfig::VIEWS);
        $twigFiles = array_merge(
            glob($viewsRoot . '/*.twig') ?: [],
            glob($viewsRoot . '/*/*.twig') ?: [],
            glob($viewsRoot . '/*/*/*.twig') ?: [],
        );
        foreach ($twigFiles as $file) {
            if (!is_file($file)) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file, strlen($viewsRoot) + 1));
            $real = realpath($file);
            if (is_string($real)) {
                $map[$rel] = $real;
            }
        }

        return ['core' => $map];
    }

    private function warmupRoutes(): array
    {
        $compiled = [];
        foreach ($this->router->routes() as $name => $route) {
            if (is_string($name) && $route instanceof RouteDefinition) {
                $compiled[$name] = [
                    'method' => $route->method->value,
                    'slug_key' => $route->slugKey,
                    'controller' => $route->controller,
                    'action' => $route->action,
                    'group' => $route->group->value,
                    'localized' => $route->localized,
                    'is_admin' => $route->isAdmin,
                ];
            }
        }

        return $compiled;
    }

    private function writeJson(string $path, array $data): void
    {
        file_put_contents($path, (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }
}
