<?php

declare(strict_types=1);

namespace App\Config;

use App\Contracts\FileLoaderInterface;
use App\Enums\Environment;
use App\Enums\LangKey;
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
