<?php

declare(strict_types=1);

namespace App\I18n;

use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\ConfigInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\LogChannel;
use App\Logging\LoggerFactory;
use BackedEnum;

final class Translator implements TranslatorInterface
{
    private Locale $currentLocale;
    private array $namespaces = [];
    private array $catalogCache = [];

    public function __construct(
        private readonly ConfigInterface $config = new ConfigRepository(),
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly FileLoaderInterface $fileLoader = new FileLoader(),
        private readonly LoggerFactoryInterface $loggerFactory = new LoggerFactory(),
    ) {
        $this->currentLocale = $this->config->defaultLocale();
        $this->namespaces['core'] = $this->fileConfig->path(FileConfig::LANG);
    }

    public function get(LangKey|string $key, array $params = [], ?Locale $locale = null, string $namespace = 'core'): string
    {
        $rawKey = $key instanceof LangKey ? $key->value : $key;
        $targetLocale = $locale ?? $this->currentLocale;

        $catalog = $this->loadCatalog($targetLocale, $namespace);
        $template = $catalog[$rawKey] ?? null;

        if (!is_string($template)) {
            $fallbackLocale = $this->config->fallbackLocale();
            if ($fallbackLocale !== $targetLocale) {
                $fallbackCatalog = $this->loadCatalog($fallbackLocale, $namespace);
                $template = $fallbackCatalog[$rawKey] ?? null;
            }
        }

        if (!is_string($template) && $namespace !== 'core') {
            $coreCatalog = $this->loadCatalog($targetLocale, 'core');
            $template = $coreCatalog[$rawKey] ?? null;
        }

        if (!is_string($template)) {
            $this->loggerFactory->channel(LogChannel::APP)->warning('Missing translation key', [
                'key' => $rawKey,
                'locale' => $targetLocale->value,
                'namespace' => $namespace,
            ]);

            return $rawKey;
        }

        return $this->interpolate($template, $params);
    }

    public function has(LangKey|string $key, ?Locale $locale = null, string $namespace = 'core'): bool
    {
        $rawKey = $key instanceof LangKey ? $key->value : $key;
        $targetLocale = $locale ?? $this->currentLocale;
        $catalog = $this->loadCatalog($targetLocale, $namespace);

        return isset($catalog[$rawKey]) && is_string($catalog[$rawKey]);
    }

    public function locale(): Locale
    {
        return $this->currentLocale;
    }

    public function setLocale(Locale $locale): void
    {
        $this->currentLocale = $locale;
    }

    public function registerNamespace(string $namespace, string $langDirectory): void
    {
        $this->namespaces[$namespace] = rtrim($langDirectory, '/\\');
        $this->catalogCache = [];
    }

    public function unregisterNamespace(string $namespace): void
    {
        if ($namespace === 'core') {
            return;
        }
        unset($this->namespaces[$namespace]);
        $this->catalogCache = [];
    }

    public function allKeys(Locale $locale, string $namespace = 'core'): array
    {
        return $this->loadCatalog($locale, $namespace);
    }

    private function loadCatalog(Locale $locale, string $namespace): array
    {
        $cacheKey = $namespace . '::' . $locale->value;
        if (isset($this->catalogCache[$cacheKey]) && is_array($this->catalogCache[$cacheKey])) {
            return $this->catalogCache[$cacheKey];
        }

        $baseDir = $this->namespaces[$namespace] ?? null;
        if (!is_string($baseDir)) {
            return [];
        }

        $localeDir = $baseDir . '/' . $locale->value;
        if (!is_dir($localeDir)) {
            return $this->catalogCache[$cacheKey] = [];
        }

        $files = glob($localeDir . '/*.php');
        if (!is_array($files)) {
            return $this->catalogCache[$cacheKey] = [];
        }
        sort($files);

        $merged = [];
        foreach ($files as $file) {
            $entries = $this->fileLoader->loadPhpArray($file);
            foreach ($entries as $entryKey => $entryVal) {
                if (is_string($entryKey) && is_string($entryVal)) {
                    $merged[$entryKey] = $entryVal;
                }
            }
        }

        return $this->catalogCache[$cacheKey] = $merged;
    }

    private function interpolate(string $template, array $params): string
    {
        if ($params === []) {
            return $template;
        }

        $replacements = [];
        foreach ($params as $key => $value) {
            $paramName = (string) $key;
            $paramVal = $value instanceof BackedEnum ? (string) $value->value : (is_scalar($value) ? (string) $value : '');
            $replacements[':' . ltrim($paramName, ':')] = $paramVal;
        }

        return strtr($template, $replacements);
    }
}
