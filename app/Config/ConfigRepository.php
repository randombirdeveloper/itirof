<?php

declare(strict_types=1);

namespace App\Config;

use App\Contracts\ConfigInterface;
use App\Contracts\FileLoaderInterface;
use App\Enums\CacheDriver;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\ConfigException;

final class ConfigRepository implements ConfigInterface
{
    private array $items = [];

    public function __construct(
        array $initialItems = [],
        ?FileConfig $fileConfig = null,
        ?FileLoaderInterface $fileLoader = null,
    ) {
        $config = $fileConfig ?? new FileConfig();
        $loader = $fileLoader ?? new FileLoader($config);
        $appConfigPath = $config->path(FileConfig::CONFIG, 'app.php');

        if ($loader->exists($appConfigPath)) {
            $this->items = $loader->loadPhpArray($appConfigPath);
        }

        foreach ($initialItems as $key => $value) {
            if (is_string($key)) {
                $this->items[$key] = $value;
            }
        }

        $this->assertProductionSecrets();
    }

    public function assertProductionSecrets(): void
    {
        if ($this->environment() !== Environment::PRODUCTION) {
            return;
        }

        $appKey = trim($this->getString(ConfigKey::APP_KEY));
        $dbPassword = trim($this->getString(ConfigKey::DB_PASSWORD));
        $redisPassword = trim($this->getString(ConfigKey::REDIS_PASSWORD));
        $driver = CacheDriver::tryFrom($this->getString(ConfigKey::CACHE_DRIVER, CacheDriver::REDIS->value)) ?? CacheDriver::REDIS;

        if (
            $appKey === ''
            || $appKey === EnvironmentLoader::DEFAULT_APP_KEY
            || strlen($appKey) < 32
            || $dbPassword === ''
            || ($driver === CacheDriver::REDIS && $redisPassword === '')
        ) {
            throw new ConfigException(LangKey::ERROR_CONFIG_INVALID);
        }
    }

    public function get(ConfigKey $key, mixed $default = null): mixed
    {
        return $this->items[$key->value] ?? $default;
    }

    public function getString(ConfigKey $key, string $default = ''): string
    {
        $value = $this->get($key, $default);

        return is_scalar($value) ? (string) $value : $default;
    }

    public function getInt(ConfigKey $key, int $default = 0): int
    {
        $value = $this->get($key, $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function getBool(ConfigKey $key, bool $default = false): bool
    {
        $value = $this->get($key, $default);
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
        }

        return (bool) $value;
    }

    public function getArray(ConfigKey $key, array $default = []): array
    {
        $value = $this->get($key, $default);

        return is_array($value) ? $value : $default;
    }

    public function set(ConfigKey $key, mixed $value): void
    {
        $this->items[$key->value] = $value;
    }

    public function environment(): Environment
    {
        $raw = $this->getString(ConfigKey::APP_ENV, Environment::LOCAL->value);

        return Environment::tryFrom($raw) ?? Environment::LOCAL;
    }

    public function defaultLocale(): Locale
    {
        $raw = $this->getString(ConfigKey::APP_LOCALE, Locale::EN->value);

        return Locale::tryFrom($raw) ?? Locale::EN;
    }

    public function fallbackLocale(): Locale
    {
        $raw = $this->getString(ConfigKey::APP_FALLBACK_LOCALE, Locale::EN->value);

        return Locale::tryFrom($raw) ?? Locale::EN;
    }

    public function supportedLocales(): array
    {
        $raw = $this->getArray(ConfigKey::APP_SUPPORTED_LOCALES, [Locale::EN->value, Locale::TR->value]);
        $locales = [];
        foreach ($raw as $item) {
            if ($item instanceof Locale) {
                $locales[] = $item;
            } elseif (is_string($item)) {
                $locale = Locale::tryFrom($item);
                if ($locale !== null) {
                    $locales[] = $locale;
                }
            }
        }

        return $locales !== [] ? $locales : [Locale::EN, Locale::TR];
    }
}
