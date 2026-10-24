<?php

declare(strict_types=1);

namespace App\Kernel;

use App\Contracts\ContainerInterface;
use App\Contracts\HttpKernelInterface;
use App\Extensions\ExtensionRuntime;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class Application
{
    private bool $booted = false;

    public function __construct(
        private readonly ContainerInterface $container = new Container(),
        private readonly ProviderRegistry $providers = new ProviderRegistry(),
    ) {
        $this->container->instance(self::class, $this);
        $this->container->instance(ProviderRegistry::class, $this->providers);
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        $this->providers->registerAll($this->container);
        $this->providers->bootAll($this->container);

        if ($this->container->has(ExtensionRuntime::class)) {
            $runtime = $this->container->get(ExtensionRuntime::class);
            if ($runtime instanceof ExtensionRuntime) {
                $runtime->bootAttached();
            }
        }

        $this->booted = true;
    }

    public function isBooted(): bool
    {
        return $this->booted;
    }

    public function container(): ContainerInterface
    {
        return $this->container;
    }

    public function providers(): ProviderRegistry
    {
        return $this->providers;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->booted) {
            $this->boot();
        }

        $kernel = $this->container->get(HttpKernelInterface::class);
        if (!$kernel instanceof HttpKernelInterface) {
            throw new \App\Exceptions\ContainerException();
        }

        return $kernel->handle($request);
    }
}
