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
use App\Enums\Environment;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\LogChannel;
use App\Logging\LoggerFactory;
use BackedEnum;

final class Translator implements TranslatorInterface
{
    private static array $sharedCatalogs = [];
    private static bool $diskLoaded = false;
    private static bool $diskDirty = false;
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

        $template = $this->resolveKey($rawKey, $targetLocale, $namespace);

        if ($template === null) {
            $fallbackLocale = $this->config->fallbackLocale();
            if ($fallbackLocale !== $targetLocale) {
                $template = $this->resolveKey($rawKey, $fallbackLocale, $namespace);
            }
        }

        if ($template === null) {
            $this->loggerFactory->channel(LogChannel::APP)->warning(LangKey::LOG_TRANSLATION_MISSING->value, [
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

        return $this->resolveKey($rawKey, $targetLocale, $namespace) !== null;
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
        unset($this->namespaces[$namespace]);
        $this->namespaces[$namespace] = rtrim($langDirectory, '/\\');
        foreach (Locale::cases() as $loc) {
            unset($this->catalogCache[$namespace . '::' . $loc->value]);
        }
    }

    public function unregisterNamespace(string $namespace): void
    {
        if ($namespace === 'core') {
            return;
        }
        unset($this->namespaces[$namespace]);
        foreach (Locale::cases() as $loc) {
            unset($this->catalogCache[$namespace . '::' . $loc->value]);
        }
    }

    public function allKeys(Locale $locale, string $namespace = 'core'): array
    {
        return $this->loadCatalog($locale, $namespace);
    }

    private function resolveKey(string $rawKey, Locale $locale, string $namespace): ?string
    {
        if ($rawKey === '') {
            return null;
        }

        $primary = $this->loadCatalog($locale, $namespace)[$rawKey] ?? null;
        if (is_string($primary)) {
            return $primary;
        }

        if (str_starts_with($rawKey, 'ext.')) {
            $parts = explode('.', $rawKey, 3);
            $normalizedTarget = isset($parts[1]) ? 'vendor/' . str_replace(['-', '_'], '', $parts[1]) : null;
            if ($normalizedTarget !== null) {
                foreach (array_keys($this->namespaces) as $registeredNs) {
                    if (is_string($registeredNs) && $registeredNs !== $namespace && str_replace(['-', '_'], '', $registeredNs) === $normalizedTarget) {
                        $val = $this->loadCatalog($locale, $registeredNs)[$rawKey] ?? null;
                        if (is_string($val)) {
                            return $val;
                        }
                    }
                }
            }
        } elseif (str_starts_with($rawKey, 'theme.')) {
            foreach (array_reverse(array_keys($this->namespaces)) as $registeredNs) {
                if (is_string($registeredNs) && $registeredNs !== $namespace && ($registeredNs === 'theme' || str_starts_with($registeredNs, 'theme.'))) {
                    $val = $this->loadCatalog($locale, $registeredNs)[$rawKey] ?? null;
                    if (is_string($val)) {
                        return $val;
                    }
                }
            }
        }

        foreach (array_reverse(array_keys($this->namespaces)) as $registeredNs) {
            if (!is_string($registeredNs) || $registeredNs === 'core' || $registeredNs === $namespace) {
                continue;
            }
            $candidate = $this->loadCatalog($locale, $registeredNs)[$rawKey] ?? null;
            if (is_string($candidate)) {
                return $candidate;
            }
        }

        if ($namespace !== 'core') {
            $coreVal = $this->loadCatalog($locale, 'core')[$rawKey] ?? null;
            if (is_string($coreVal)) {
                return $coreVal;
            }
        }

        return null;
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

        $useDisk = $this->config->environment() !== Environment::TESTING
            && $this->fileLoader instanceof FileLoader
            && $this->fileConfig->root() === FileConfig::rootPath();
        if ($useDisk && !self::$diskLoaded) {
            $this->loadDiskCache();
        }
        $sharedKey = $cacheKey . '::' . $baseDir;
        $localeDir = $baseDir . '/' . $locale->value;
        $files = is_dir($localeDir) ? glob($localeDir . '/*.php') : false;
        if (!is_array($files) || $files === []) {
            if ($useDisk) {
                self::$sharedCatalogs[$sharedKey] = [];
                $this->saveDiskCache();
            }

            return $this->catalogCache[$cacheKey] = [];
        }
        sort($files);
        $maxMtime = 0;
        foreach ($files as $f) {
            $maxMtime = max($maxMtime, (int) filemtime($f));
        }
        $sharedKey .= '::' . $maxMtime;
        if ($useDisk && isset(self::$sharedCatalogs[$sharedKey]) && is_array(self::$sharedCatalogs[$sharedKey])) {
            return $this->catalogCache[$cacheKey] = self::$sharedCatalogs[$sharedKey];
        }

        $merged = [];
        foreach ($files as $file) {
            $fileGroup = basename($file, '.php');
            $entries = $this->fileLoader->loadPhpArray($file);
            $this->flattenEntries($entries, '', $fileGroup, $merged, $namespace);
        }
        if ($useDisk) {
            self::$sharedCatalogs[$sharedKey] = $merged;
            $this->saveDiskCache();
        }

        return $this->catalogCache[$cacheKey] = $merged;
    }

    private function loadDiskCache(): void
    {
        self::$diskLoaded = true;
        $file = $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'i18n_catalogs.json');
        if (!is_file($file) || (time() - (int) filemtime($file)) >= 3600) {
            return;
        }
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded)) {
            self::$sharedCatalogs = $decoded;
        }
    }

    private function saveDiskCache(): void
    {
        if (self::$diskDirty) {
            return;
        }
        self::$diskDirty = true;
        $file = $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'i18n_catalogs.json');
        register_shutdown_function(static function () use ($file): void {
            if (!is_dir(dirname($file))) {
                mkdir(dirname($file), 0775, true);
            }
            $existing = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
            $merged = is_array($existing) ? array_replace($existing, self::$sharedCatalogs) : self::$sharedCatalogs;
            file_put_contents($file, (string) json_encode($merged), LOCK_EX);
        });
    }

    private function flattenEntries(array $entries, string $prefix, string $fileGroup, array &$merged, string $namespace = ''): void
    {
        $extSlug = str_starts_with($namespace, 'vendor/') ? substr($namespace, 7) : '';
        foreach ($entries as $entryKey => $entryVal) {
            if (!is_string($entryKey)) {
                continue;
            }
            $fullKey = $prefix === '' ? $entryKey : $prefix . '.' . $entryKey;
            if (is_string($entryVal)) {
                $merged[$fullKey] = $entryVal;
                if (!str_starts_with($fullKey, $fileGroup . '.') && !str_starts_with($fullKey, 'ext.') && !str_starts_with($fullKey, 'theme.')) {
                    $merged[$fileGroup . '.' . $fullKey] ??= $entryVal;
                }
                if ($extSlug !== '' && $fileGroup === 'ext' && !str_starts_with($fullKey, 'ext.')) {
                    $merged['ext.' . $extSlug . '.' . $fullKey] ??= $entryVal;
                    $merged['ext.' . str_replace(['-', '_'], '', $extSlug) . '.' . $fullKey] ??= $entryVal;
                }
            } elseif (is_array($entryVal)) {
                $this->flattenEntries($entryVal, $fullKey, $fileGroup, $merged, $namespace);
            }
        }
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
