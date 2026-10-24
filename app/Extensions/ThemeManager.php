<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\FileLoaderInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\LangKey;
use App\Exceptions\ExtensionException;
use App\I18n\Translator;
use App\View\TwigRenderer;

final class ThemeManager
{
    private string $activeTheme = 'default';
    private array $activeManifest = [];
    private array $registeredViewDirs = [];
    private array $registeredTransNamespaces = [];

    public function __construct(
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly FileLoaderInterface $fileLoader = new FileLoader(),
        private readonly ManifestValidator $validator = new ManifestValidator(),
        private readonly TwigRenderer $twig = new TwigRenderer(),
        private readonly TranslatorInterface $translator = new Translator(),
    ) {}

    public function activate(string $themeSlug): array
    {
        if (preg_match('/^[a-z0-9_-]+$/', $themeSlug) !== 1) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['theme' => $themeSlug]);
        }

        $chain = $this->resolveThemeChain($themeSlug);

        foreach ($this->registeredViewDirs as $dir) {
            if (is_string($dir)) {
                $this->twig->removePath($dir);
            }
        }
        foreach ($this->registeredTransNamespaces as $ns) {
            if (is_string($ns)) {
                $this->translator->unregisterNamespace($ns);
            }
        }
        $this->registeredViewDirs = [];
        $this->registeredTransNamespaces = [];

        $orderedViews = [];

        foreach (array_reverse($chain) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $slug = is_string($item['slug'] ?? null) ? $item['slug'] : '';
            $manifest = is_array($item['manifest'] ?? null) ? $item['manifest'] : [];
            $viewsRel = is_string($manifest['views'] ?? null) ? $manifest['views'] : 'views';
            $viewDir = $this->fileConfig->path(FileConfig::THEMES, $slug . '/' . $viewsRel);
            if (is_dir($viewDir)) {
                $orderedViews[] = $viewDir;
            }

            $transRel = is_string($manifest['translations'] ?? null) ? $manifest['translations'] : 'resources/lang';
            $transDir = $this->fileConfig->path(FileConfig::THEMES, $slug . '/' . $transRel);
            if (is_dir($transDir)) {
                $ns = 'theme.' . $slug;
                $this->translator->registerNamespace($ns, $transDir);
                $this->registeredTransNamespaces[] = $ns;
            }
        }

        foreach ($orderedViews as $viewDir) {
            $this->twig->addPath($viewDir, prepend: true);
            $this->registeredViewDirs[] = $viewDir;
        }

        $primary = is_array($chain[0] ?? null) ? $chain[0] : [];
        $this->activeTheme = $themeSlug;
        $this->activeManifest = is_array($primary['manifest'] ?? null) ? $primary['manifest'] : [];

        return $this->activeManifest;
    }

    public function activeTheme(): string
    {
        return $this->activeTheme;
    }

    public function activeManifest(): array
    {
        return $this->activeManifest;
    }

    private function resolveThemeChain(string $themeSlug, array $visited = []): array
    {
        if (in_array($themeSlug, $visited, true)) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_DEPENDENCY, parameters: ['theme' => $themeSlug]);
        }

        $visited[] = $themeSlug;
        $manifestPath = $this->fileConfig->path(FileConfig::THEMES, $themeSlug . '/theme.json');
        $manifest = $this->fileLoader->loadJson($manifestPath);
        $this->validator->validateTheme($manifest);

        $chain = [
            [
                'slug' => $themeSlug,
                'manifest' => $manifest,
            ],
        ];

        $parent = $manifest['parent'] ?? null;
        if (is_string($parent) && $parent !== '') {
            $parentChain = $this->resolveThemeChain($parent, $visited);
            $chain = array_merge($chain, $parentChain);
        }

        return $chain;
    }
}
