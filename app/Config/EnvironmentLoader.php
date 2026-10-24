<?php

declare(strict_types=1);

namespace App\Config;

use App\Contracts\FileLoaderInterface;

final readonly class EnvironmentLoader
{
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

    public function secret(string $secretName, string $default = ''): string
    {
        $relativeSecret = $this->fileConfig->path(FileConfig::SECRETS, $secretName . '.txt');
        if ($this->fileLoader->exists($relativeSecret)) {
            return trim($this->fileLoader->readFile($relativeSecret));
        }

        return $this->get(strtoupper($secretName), $default);
    }
}
