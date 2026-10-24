<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder;

use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use Extensions\Pagebuilder\Repositories\LayoutRepository;
use Extensions\Pagebuilder\Repositories\LayoutVersionRepository;

final class PagebuilderProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Pagebuilder';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(LayoutRepository::class);
        $container->singleton(LayoutVersionRepository::class);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}
}
