<?php

declare(strict_types=1);

namespace App\Http;

use App\Attributes\MiddlewareMeta;
use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Contracts\ConfigInterface;
use App\Contracts\ContainerInterface;
use App\Enums\ConfigKey;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Kernel\Container;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use ReflectionAttribute;
use ReflectionClass;

final class MiddlewareRegistry
{
    private array $entries = [];
    private array $activeOverrides = [];

    public function __construct(
        private readonly ContainerInterface $container = new Container(),
        private readonly ConfigInterface $config = new ConfigRepository(),
        private readonly FileConfig $fileConfig = new FileConfig(),
        bool $autoScan = true,
    ) {
        if ($autoScan) {
            $this->scanDirectory($this->fileConfig->path(FileConfig::APP, 'Middleware'), 'App\\Middleware\\');
        }
    }

    public function scanDirectory(string $directory, string $namespacePrefix, ?string $extensionNamespace = null): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $files = glob($directory . '/*.php');
        if (!is_array($files)) {
            return;
        }
        sort($files);

        foreach ($files as $file) {
            $className = rtrim($namespacePrefix, '\\') . '\\' . basename($file, '.php');
            if (class_exists($className)) {
                $this->registerClass($className, $extensionNamespace);
            }
        }
    }

    public function registerClass(string $className, ?string $extensionNamespace = null): void
    {
        if (!class_exists($className)) {
            return;
        }

        $reflection = new ReflectionClass($className);
        if (!$reflection->implementsInterface(MiddlewareInterface::class)) {
            return;
        }

        $attributes = $reflection->getAttributes(MiddlewareMeta::class, ReflectionAttribute::IS_INSTANCEOF);
        if ($attributes === []) {
            return;
        }

        $meta = $attributes[0]->newInstance();
        $existing = $this->entries[$meta->name->value] ?? null;
        if (is_array($existing) && ($existing['extension'] ?? null) === null && $extensionNamespace !== null) {
            return;
        }

        $this->entries[$meta->name->value] = [
            'name' => $meta->name,
            'priority' => $meta->priority,
            'group' => $meta->group,
            'class' => $className,
            'extension' => $extensionNamespace,
        ];
        if ($extensionNamespace !== null) {
            $this->activeOverrides[$meta->name->value] = true;
        }
    }

    public function removeByExtension(string $extensionNamespace): void
    {
        foreach ($this->entries as $key => $entry) {
            if (is_array($entry) && ($entry['extension'] ?? null) === $extensionNamespace) {
                if (isset($entry['name']) && $entry['name'] instanceof MiddlewareName) {
                    unset($this->activeOverrides[$entry['name']->value]);
                }
                unset($this->entries[$key]);
            }
        }
    }

    public function setActive(MiddlewareName $name, bool $active): void
    {
        $this->activeOverrides[$name->value] = $active;
    }

    public function isActive(MiddlewareName $name): bool
    {
        if (array_key_exists($name->value, $this->activeOverrides)) {
            return (bool) $this->activeOverrides[$name->value];
        }

        $configured = $this->config->getArray(ConfigKey::MIDDLEWARE_ACTIVE);

        return in_array($name->value, $configured, true);
    }

    public function activeDescriptors(?MiddlewareGroup $group = null): array
    {
        $filtered = [];
        foreach ($this->entries as $entry) {
            if (!is_array($entry) || !isset($entry['name']) || !$entry['name'] instanceof MiddlewareName) {
                continue;
            }
            if (!$this->isActive($entry['name'])) {
                continue;
            }
            $entryGroup = $entry['group'] ?? MiddlewareGroup::GLOBAL;
            if (
                $group !== null
                && $entryGroup instanceof MiddlewareGroup
                && $entryGroup !== MiddlewareGroup::GLOBAL
                && $entryGroup !== $group
            ) {
                continue;
            }
            $filtered[] = $entry;
        }

        usort(
            $filtered,
            static function (array $a, array $b): int {
                $pa = is_int($a['priority'] ?? null) ? $a['priority'] : 0;
                $pb = is_int($b['priority'] ?? null) ? $b['priority'] : 0;

                return $pa <=> $pb;
            },
        );

        return $filtered;
    }

    public function buildPipeline(RequestHandlerInterface $fallbackHandler, ?MiddlewareGroup $group = null): MiddlewarePipeline
    {
        $instances = [];
        foreach ($this->activeDescriptors($group) as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $class = is_string($entry['class'] ?? null) ? $entry['class'] : '';
            if ($class === '') {
                continue;
            }
            $instance = $this->container->get($class);
            if ($instance instanceof MiddlewareInterface) {
                $instances[] = $instance;
            }
        }

        return new MiddlewarePipeline($instances, $fallbackHandler);
    }
}
