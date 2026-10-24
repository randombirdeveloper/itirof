<?php

declare(strict_types=1);

namespace App\Kernel;

use App\Config\FileConfig;
use App\Contracts\ContainerInterface;
use App\Contracts\ServiceProviderInterface;

final class ProviderRegistry
{
    private array $providers = [];
    private array $registered = [];
    private array $booted = [];

    public function __construct(
        private readonly FileConfig $fileConfig = new FileConfig(),
        bool $autoDiscover = true,
    ) {
        if ($autoDiscover) {
            $this->discover();
        }
    }

    public function add(ServiceProviderInterface|string $provider): void
    {
        $key = is_string($provider) ? $provider : $provider::class;
        if (!isset($this->providers[$key])) {
            $this->providers[$key] = $provider;
        }
    }

    public function discover(): void
    {
        $providersDir = $this->fileConfig->path(FileConfig::APP, 'Kernel/Providers');
        if (!is_dir($providersDir)) {
            return;
        }

        $files = glob($providersDir . '/*Provider.php');
        if (!is_array($files)) {
            return;
        }
        sort($files);

        foreach ($files as $file) {
            $className = 'App\\Kernel\\Providers\\' . basename($file, '.php');
            if (class_exists($className) && is_subclass_of($className, ServiceProviderInterface::class)) {
                $this->add($className);
            }
        }
    }

    public function registerAll(ContainerInterface $container): void
    {
        foreach ($this->providers as $key => $provider) {
            if (isset($this->registered[$key])) {
                continue;
            }
            $instance = is_string($provider) ? $container->make($provider) : $provider;
            if ($instance instanceof ServiceProviderInterface) {
                $this->providers[$key] = $instance;
                $instance->register($container);
                $this->registered[$key] = true;
            }
        }
    }

    public function bootAll(ContainerInterface $container): void
    {
        foreach ($this->providers as $key => $provider) {
            if (isset($this->booted[$key])) {
                continue;
            }
            $instance = is_string($provider) ? $container->make($provider) : $provider;
            if ($instance instanceof ServiceProviderInterface) {
                $instance->boot($container);
                $this->booted[$key] = true;
            }
        }
    }

    public function providers(): array
    {
        return array_values($this->providers);
    }
}
