<?php

declare(strict_types=1);

namespace App\Config;

use App\Contracts\ConfigInterface;
use App\Contracts\FileLoaderInterface;
use App\DTO\Request\InstallPlatformRequest;
use App\Enums\CacheDriver;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\ConfigException;

final readonly class EnvironmentLoader
{
    public const string DEFAULT_APP_KEY = 'test-signing-key-32-bytes-minimum';

    private FileLoaderInterface $fileLoader;
    private array $dotEnv;

    public function __construct(
        private FileConfig $fileConfig = new FileConfig(),
        ?FileLoaderInterface $fileLoader = null,
        private array $overrides = [],
    ) {
        $this->fileLoader = $fileLoader ?? new FileLoader($this->fileConfig);
        $this->dotEnv = $this->parseDotEnv();
    }

    public function get(string $name, string $default = ''): string
    {
        if (array_key_exists($name, $this->overrides) && is_scalar($this->overrides[$name])) {
            return (string) $this->overrides[$name];
        }

        if (isset($_ENV[$name]) && is_scalar($_ENV[$name])) {
            return (string) $_ENV[$name];
        }

        $envValue = getenv($name);
        if (is_string($envValue) && $envValue !== '') {
            return $envValue;
        }

        if (array_key_exists($name, $this->dotEnv) && is_string($this->dotEnv[$name]) && $this->dotEnv[$name] !== '') {
            return $this->dotEnv[$name];
        }

        return $default;
    }

    public function secret(string $secretName, string $default = '', bool $requireSecret = false): string
    {
        if (preg_match('/^[a-zA-Z0-9_-]+$/', $secretName) !== 1) {
            throw new ConfigException(LangKey::ERROR_CONFIG_INVALID, ['secret' => $secretName]);
        }

        $resolved = '';
        $dockerSecret = '/run/secrets/' . $secretName;
        if ($this->fileConfig->root() === FileConfig::rootPath() && is_file($dockerSecret) && is_readable($dockerSecret)) {
            $resolved = trim((string) file_get_contents($dockerSecret));
        }

        if ($resolved === '') {
            $relativeSecret = $this->fileConfig->path(FileConfig::SECRETS, $secretName . '.txt');
            if ($this->fileLoader->exists($relativeSecret)) {
                $resolved = trim($this->fileLoader->readFile($relativeSecret));
            }
        }

        if ($resolved === '') {
            $resolved = trim($this->get(strtoupper($secretName), ''));
        }

        $isProd = $requireSecret || (
            $this->get('APP_ENV') === Environment::PRODUCTION->value
            && ($secretName !== 'redis_password' || $this->get('CACHE_DRIVER', 'redis') === 'redis')
        );
        if ($isProd && ($resolved === '' || $resolved === self::DEFAULT_APP_KEY || ($default !== '' && $resolved === $default))) {
            throw new ConfigException(LangKey::ERROR_CONFIG_INVALID, ['secret' => $secretName]);
        }

        return $resolved !== '' ? $resolved : $default;
    }

    public function persistDotEnv(array $updates): void
    {
        $envPath = $this->fileConfig->path(FileConfig::ENV_FILE);
        $dir = dirname($envPath);
        if (!is_dir($dir) || !is_writable($dir) || (is_file($envPath) && !is_writable($envPath))) {
            return;
        }
        $existing = $this->fileLoader->exists($envPath) ? $this->fileLoader->readFile($envPath) : '';
        $lines = $existing !== '' ? (preg_split('/\r\n|\r|\n/', $existing) ?: []) : [];
        $seen = [];
        foreach ($lines as $idx => $line) {
            if (str_contains($line, '=')) {
                [$k] = explode('=', trim($line), 2);
                $cleanKey = trim($k);
                if (isset($updates[$cleanKey]) && is_scalar($updates[$cleanKey])) {
                    $lines[$idx] = $cleanKey . '=' . $this->sanitizeDotEnvValue((string) $updates[$cleanKey]);
                    $seen[$cleanKey] = true;
                }
            }
        }
        foreach ($updates as $k => $v) {
            if (is_string($k) && is_scalar($v) && !isset($seen[$k])) {
                $lines[] = $k . '=' . $this->sanitizeDotEnvValue((string) $v);
            }
        }
        file_put_contents($envPath, implode("\n", $lines) . "\n", LOCK_EX);
    }

    public function systemChecks(): array
    {
        $storageWritable = is_dir($this->fileConfig->path(FileConfig::STORAGE)) && is_writable($this->fileConfig->path(FileConfig::STORAGE));
        $cacheWritable = is_dir($this->fileConfig->path(FileConfig::STORAGE_CACHE)) && is_writable($this->fileConfig->path(FileConfig::STORAGE_CACHE));
        $uploadsWritable = is_dir($this->fileConfig->path(FileConfig::UPLOAD_DIR)) && is_writable($this->fileConfig->path(FileConfig::UPLOAD_DIR));

        return [
            ['key' => 'php_version', 'label' => 'PHP >= 8.4 (' . PHP_VERSION . ')', 'ok' => version_compare(PHP_VERSION, '8.4.0', '>=')],
            ['key' => 'ext_pdo', 'label' => 'PDO & SQL Driver', 'ok' => extension_loaded('pdo') && (extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite'))],
            ['key' => 'ext_mbstring', 'label' => 'Multibyte String (mbstring)', 'ok' => extension_loaded('mbstring')],
            ['key' => 'ext_intl', 'label' => 'Internationalization (intl)', 'ok' => extension_loaded('intl')],
            ['key' => 'ext_sodium', 'label' => 'Cryptography (sodium)', 'ok' => extension_loaded('sodium')],
            ['key' => 'dir_storage', 'label' => FileConfig::STORAGE . ' & ' . FileConfig::STORAGE_CACHE, 'ok' => $storageWritable && $cacheWritable],
            ['key' => 'dir_uploads', 'label' => FileConfig::UPLOAD_DIR, 'ok' => $uploadsWritable],
        ];
    }

    public function installEnvDefaults(ConfigInterface $config): array
    {
        $envPath = $this->fileConfig->path(FileConfig::ENV_FILE);

        return [
            'site_url' => $config->getString(ConfigKey::SITE_URL, FileConfig::SITE_URL),
            'app_locale' => $config->getString(ConfigKey::APP_LOCALE, Locale::TR->value),
            'cache_driver' => $config->getString(ConfigKey::CACHE_DRIVER, class_exists(\Redis::class) ? CacheDriver::REDIS->value : CacheDriver::FILE->value),
            'db_driver' => $config->getString(ConfigKey::DB_DRIVER, 'mysql'),
            'db_host' => $config->getString(ConfigKey::DB_HOST, '127.0.0.1'),
            'db_port' => $config->getInt(ConfigKey::DB_PORT, 3306),
            'db_name' => $config->getString(ConfigKey::DB_NAME, 'itirof'),
            'db_user' => $config->getString(ConfigKey::DB_USER, 'itirof_user'),
            'env_writable' => $config->environment() !== Environment::TESTING && ((is_file($envPath) && is_writable($envPath)) || (!is_file($envPath) && is_writable($this->fileConfig->root()))),
        ];
    }

    public function persistInstallConfig(ConfigInterface $config, InstallPlatformRequest $request): void
    {
        $siteUrl = rtrim(trim($request->site_url), '/');
        if ($siteUrl !== '') {
            $config->set(ConfigKey::SITE_URL, $siteUrl);
            $config->set(ConfigKey::APP_URL, $siteUrl);
        }
        $config->set(ConfigKey::APP_LOCALE, $request->app_locale->value);
        $config->set(ConfigKey::CACHE_DRIVER, $request->cache_driver->value);
        if (!$request->write_env) {
            return;
        }
        $currentKey = $config->getString(ConfigKey::APP_KEY, '');
        $appKey = ($currentKey === '' || $currentKey === self::DEFAULT_APP_KEY) ? bin2hex(random_bytes(32)) : $currentKey;
        $updates = [
            'APP_URL' => $siteUrl,
            'SITE_URL' => $siteUrl,
            'ASSETS_URL' => $siteUrl . '/' . FileConfig::ASSETS_DIST,
            'UPLOADS_URL' => $siteUrl . '/uploads',
            'APP_KEY' => $appKey,
            'APP_LOCALE' => $request->app_locale->value,
            'CACHE_DRIVER' => $request->cache_driver->value,
            'DB_DRIVER' => $request->db_driver,
            'DB_HOST' => $request->db_host,
            'DB_PORT' => (string) $request->db_port,
            'DB_NAME' => $request->db_name,
            'DB_USER' => $request->db_user,
        ];
        if ($request->db_password !== '') {
            $updates['DB_PASSWORD'] = $request->db_password;
        }
        $this->persistDotEnv($updates);
    }

    private function sanitizeDotEnvValue(string $value): string
    {
        $clean = str_replace(["\r", "\n", "\0"], '', trim($value));

        return str_contains($clean, ' ') ? '"' . addslashes($clean) . '"' : $clean;
    }

    private function parseDotEnv(): array
    {
        $envPath = $this->fileConfig->path(FileConfig::ENV_FILE);
        if (!$this->fileLoader->exists($envPath)) {
            return [];
        }

        $raw = $this->fileLoader->readFile($envPath);
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $parsed = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }

            [$rawKey, $rawValue] = explode('=', $trimmed, 2);
            $key = trim($rawKey);
            if (str_starts_with($key, 'export ')) {
                $key = trim(substr($key, 7));
            }
            if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $key) !== 1) {
                continue;
            }

            $value = trim($rawValue);
            $len = strlen($value);
            if ($len >= 2 && $value[0] === '"' && $value[$len - 1] === '"') {
                $value = str_replace(['\"', '\\\\'], ['"', '\\'], substr($value, 1, -1));
            } elseif ($len >= 2 && $value[0] === "'" && $value[$len - 1] === "'") {
                $value = substr($value, 1, -1);
            } else {
                $commentPos = strpos($value, ' #');
                if ($commentPos !== false) {
                    $value = rtrim(substr($value, 0, $commentPos));
                }
            }

            $parsed[$key] = $value;
        }

        return $parsed;
    }
}
