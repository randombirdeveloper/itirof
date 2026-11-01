<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Assets\AssetBundler;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\CommandInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\I18n\Translator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final readonly class AssetsPublishCommand implements CommandInterface
{
    public function __construct(
        private FileConfig $fileConfig = new FileConfig(),
        private FileLoaderInterface $fileLoader = new FileLoader(),
        private TranslatorInterface $translator = new Translator(),
        private AssetBundler $bundler = new AssetBundler(),
    ) {}

    public function name(): CommandName
    {
        return CommandName::ASSETS_PUBLISH;
    }

    public function execute(array $arguments = []): string
    {
        $targetRoot = $this->fileConfig->path(FileConfig::PUBLIC_ASSETS_DIST);
        if (!is_dir($targetRoot)) {
            mkdir($targetRoot, 0775, true);
        }

        foreach ($this->sourceDirectories() as $sourceDir) {
            if (is_string($sourceDir)) {
                $this->copyDirectory($sourceDir, $targetRoot);
            }
        }

        $themeCss = [];
        $themeJs = [];
        $defaultThemeJson = $this->fileConfig->path(FileConfig::THEMES, 'default/theme.json');
        if ($this->fileLoader->exists($defaultThemeJson)) {
            $manifest = $this->fileLoader->loadJson($defaultThemeJson);
            $assets = is_array($manifest['assets'] ?? null) ? $manifest['assets'] : [];
            $themeCss = is_array($assets['css'] ?? null) ? $assets['css'] : [];
            $themeJs = is_array($assets['js'] ?? null) ? $assets['js'] : [];
            if ($themeCss !== []) {
                $this->bundler->bundleCss($themeCss, FileConfig::BUNDLE_THEME_CSS);
            }
            if ($themeJs !== []) {
                $this->bundler->bundleModuleRegistry(array_merge(['loader.js'], $themeJs), FileConfig::BUNDLE_THEME_JS);
            }
        }

        $extensionCss = [];
        $extensionJs = [];
        $extManifests = glob($this->fileConfig->path(FileConfig::EXTENSIONS) . '/*/extension.json');
        if (is_array($extManifests)) {
            foreach ($extManifests as $manifestFile) {
                if ($this->fileLoader->exists($manifestFile)) {
                    $extManifest = $this->fileLoader->loadJson($manifestFile);
                    $extAssets = is_array($extManifest['assets'] ?? null) ? $extManifest['assets'] : [];
                    foreach (is_array($extAssets['css'] ?? null) ? $extAssets['css'] : [] as $cssFile) {
                        if (is_string($cssFile) && $cssFile !== '') {
                            $extensionCss[] = $cssFile;
                        }
                    }
                    foreach (is_array($extAssets['js'] ?? null) ? $extAssets['js'] : [] as $jsFile) {
                        if (is_string($jsFile) && $jsFile !== '') {
                            $extensionJs[] = $jsFile;
                        }
                    }
                }
            }
        }

        if ($themeCss !== []) {
            $appCss = array_merge($themeCss, array_values(array_unique($extensionCss)));
            $this->bundler->bundleCss($appCss, FileConfig::BUNDLE_APP_CSS);
            $appJs = array_merge(['loader.js'], $themeJs, array_values(array_unique($extensionJs)));
            $this->bundler->bundleModuleRegistry($appJs, FileConfig::BUNDLE_APP_JS);
        }

        $adminThemeJson = $this->fileConfig->path(FileConfig::THEMES, 'admin-default/theme.json');
        if ($this->fileLoader->exists($adminThemeJson)) {
            $adminManifest = $this->fileLoader->loadJson($adminThemeJson);
            $adminAssets = is_array($adminManifest['assets'] ?? null) ? $adminManifest['assets'] : [];
            $adminCss = array_values(array_filter(is_array($adminAssets['css'] ?? null) ? $adminAssets['css'] : [], 'is_string'));
            $adminJs = array_values(array_filter(is_array($adminAssets['js'] ?? null) ? $adminAssets['js'] : [], 'is_string'));
            $oceanJson = $this->fileConfig->path(FileConfig::THEMES, 'admin-ocean/theme.json');
            if ($this->fileLoader->exists($oceanJson)) {
                $oceanManifest = $this->fileLoader->loadJson($oceanJson);
                $oceanAssets = is_array($oceanManifest['assets'] ?? null) ? $oceanManifest['assets'] : [];
                foreach (is_array($oceanAssets['css'] ?? null) ? $oceanAssets['css'] : [] as $oceanCss) {
                    if (is_string($oceanCss) && $oceanCss !== '') {
                        $adminCss[] = $oceanCss;
                    }
                }
            }
            if ($adminCss !== []) {
                $bundledAdmin = array_merge($themeCss, array_values(array_unique($adminCss)), array_values(array_unique($extensionCss)));
                $this->bundler->bundleCss($bundledAdmin, FileConfig::BUNDLE_ADMIN_CSS);
            }
            if ($adminJs !== []) {
                $bundledAdminJs = array_merge(['loader.js'], $themeJs, $adminJs, array_values(array_unique($extensionJs)));
                $this->bundler->bundleModuleRegistry($bundledAdminJs, FileConfig::BUNDLE_ADMIN_JS);
            }
        }

        $distFonts = $targetRoot . DIRECTORY_SEPARATOR . 'webfonts';
        $fallbackFonts = dirname($targetRoot) . DIRECTORY_SEPARATOR . 'webfonts';
        if (is_dir($distFonts)) {
            $this->copyDirectory($distFonts, $fallbackFonts);
        }

        $digestFile = $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'asset_digests.json');
        if (is_file($digestFile)) {
            unlink($digestFile);
        }

        return $this->translator->get(LangKey::CLI_ASSETS_PUBLISHED);
    }

    private function sourceDirectories(): array
    {
        $dirs = [$this->fileConfig->path(FileConfig::ASSETS_DIST)];

        foreach ([FileConfig::THEMES, FileConfig::EXTENSIONS] as $group) {
            $matches = glob($this->fileConfig->path($group) . '/*/' . FileConfig::ASSETS_DIST, GLOB_ONLYDIR);
            if (is_array($matches)) {
                foreach ($matches as $match) {
                    $dirs[] = $match;
                }
            }
        }

        return $dirs;
    }

    private function copyDirectory(string $sourceDir, string $targetRoot): void
    {
        if (!is_dir($sourceDir)) {
            return;
        }

        $prefixLen = strlen(rtrim($sourceDir, '/\\')) + 1;
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sourceDir));

        foreach ($iterator as $item) {
            if (!$item instanceof SplFileInfo || !$item->isFile()) {
                continue;
            }
            $sourceFile = $item->getPathname();
            $relative = substr($sourceFile, $prefixLen);
            $destFile = $targetRoot . DIRECTORY_SEPARATOR . $relative;
            $destDir = dirname($destFile);
            if (!is_dir($destDir)) {
                mkdir($destDir, 0775, true);
            }
            $content = $this->fileLoader->readFile($sourceFile);
            file_put_contents($destFile, $content);
        }
    }
}
