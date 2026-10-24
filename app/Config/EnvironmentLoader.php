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

    public function __construct(
        private FileConfig $fileConfig = new FileConfig(),
        private FileLoaderInterface $fileLoader = new FileLoader(),
        private array $overrides = [],
    ) {}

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

        return $default;
    }

    public function secret(string $secretName, string $default = '', bool $requireSecret = false): string
    {
        if (preg_match('/^[a-zA-Z0-9_-]+$/', $secretName) !== 1) {
            throw new ConfigException(LangKey::ERROR_CONFIG_INVALID, ['secret' => $secretName]);
        }

        $resolved = '';
        $dockerSecret = '/run/secrets/' . $secretName;
        if (is_file($dockerSecret) && is_readable($dockerSecret)) {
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

        $isProd = $requireSecret || $this->get('APP_ENV') === Environment::PRODUCTION->value;
        if ($isProd && ($resolved === '' || $resolved === self::DEFAULT_APP_KEY || ($default !== '' && $resolved === $default))) {
            throw new ConfigException(LangKey::ERROR_CONFIG_INVALID, ['secret' => $secretName]);
        }

        return $resolved !== '' ? $resolved : $default;
    }
}
