<?php

declare(strict_types=1);

namespace Extensions\Example;

use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use Extensions\Example\Listeners\HeaderBadge;
use Extensions\Example\Repositories\ExampleItemRepository;

final class ExampleProvider implements ExtensionProviderInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->singleton(ExampleItemRepository::class);
        $container->singleton(HeaderBadge::class);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}
}
