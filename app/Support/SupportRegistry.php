<?php

declare(strict_types=1);

namespace App\Support;

use App\Config\FileConfig;
use App\Contracts\ContainerInterface;
use App\Contracts\FormatterInterface;
use App\Contracts\HttpClientInterface;
use App\Contracts\LocalizedDateInterface;
use App\Contracts\RedirectGuardInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\SeoInterface;
use App\Contracts\SluggerInterface;
use App\Contracts\SupportRegistryInterface;
use App\Contracts\UploaderInterface;
use App\Enums\LangKey;
use App\Exceptions\ServiceNotFoundException;
use App\Kernel\Container;
use App\Security\RedirectGuard;

final class SupportRegistry implements SupportRegistryInterface
{
    private array $services = [];

    public function __construct(
        private readonly ContainerInterface $container = new Container(),
        private readonly FileConfig $fileConfig = new FileConfig(),
        bool $autoDiscover = true,
    ) {
        $this->registerDefaults();
        if ($autoDiscover) {
            $this->discover();
        }
    }

    public function register(string $id, string $concrete): void
    {
        $this->services[$id] = $concrete;
    }

    public function discover(): void
    {
        $dir = $this->fileConfig->path(FileConfig::APP, 'Support');
        if (!is_dir($dir)) {
            return;
        }

        $files = glob($dir . '/*.php');
        if (!is_array($files)) {
            return;
        }
        sort($files);

        foreach ($files as $file) {
            $short = basename($file, '.php');
            if ($short === 'SupportRegistry') {
                continue;
            }
            $class = 'App\\Support\\' . $short;
            $contract = 'App\\Contracts\\' . $short . 'Interface';
            if (class_exists($class)) {
                $this->services[$class] = $class;
                if (interface_exists($contract)) {
                    $this->services[$contract] = $class;
                }
            }
        }
    }

    public function has(string $id): bool
    {
        return isset($this->services[$id]);
    }

    public function get(string $id): object
    {
        $target = $this->services[$id] ?? null;
        if (!is_string($target)) {
            throw new ServiceNotFoundException(LangKey::ERROR_CONTAINER_NOT_FOUND, ['id' => $id]);
        }

        $resolved = $this->container->get($target);
        if (!is_object($resolved)) {
            throw new ServiceNotFoundException(LangKey::ERROR_CONTAINER_NOT_FOUND, ['id' => $id]);
        }

        return $resolved;
    }

    public function registered(): array
    {
        return $this->services;
    }

    public function sanitizer(): SanitizerInterface
    {
        $service = $this->get(SanitizerInterface::class);

        return $service instanceof SanitizerInterface ? $service : new Sanitizer();
    }

    public function localizedDate(): LocalizedDateInterface
    {
        $service = $this->get(LocalizedDateInterface::class);

        return $service instanceof LocalizedDateInterface ? $service : new LocalizedDate();
    }

    public function uploader(): UploaderInterface
    {
        $service = $this->get(UploaderInterface::class);

        return $service instanceof UploaderInterface ? $service : new Uploader();
    }

    public function seo(): SeoInterface
    {
        $service = $this->get(SeoInterface::class);

        return $service instanceof SeoInterface ? $service : new Seo();
    }

    public function slugger(): SluggerInterface
    {
        $service = $this->get(SluggerInterface::class);

        return $service instanceof SluggerInterface ? $service : new Slugger();
    }

    public function formatter(): FormatterInterface
    {
        $service = $this->get(FormatterInterface::class);

        return $service instanceof FormatterInterface ? $service : new Formatter();
    }

    public function httpClient(): HttpClientInterface
    {
        $service = $this->get(HttpClientInterface::class);

        return $service instanceof HttpClientInterface ? $service : new HttpClient();
    }

    public function redirectGuard(): RedirectGuardInterface
    {
        $service = $this->get(RedirectGuardInterface::class);

        return $service instanceof RedirectGuardInterface ? $service : new RedirectGuard();
    }

    private function registerDefaults(): void
    {
        $this->services[RedirectGuard::class] = RedirectGuard::class;
        $this->services[RedirectGuardInterface::class] = RedirectGuard::class;
    }
}
