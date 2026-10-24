<?php

declare(strict_types=1);

namespace Extensions\Menu;

use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use Extensions\Menu\Repositories\MenuItemRepository;
use Extensions\Menu\Repositories\MenuItemTranslationRepository;
use Extensions\Menu\Repositories\MenuRepository;
use Extensions\Menu\Services\MenuTargetValidator;
use Extensions\Menu\Services\MenuTreeService;

final class MenuProvider implements ExtensionProviderInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->singleton(MenuRepository::class);
        $container->singleton(MenuItemRepository::class);
        $container->singleton(MenuItemTranslationRepository::class);
        $container->singleton(MenuTargetValidator::class);
        $container->singleton(MenuTreeService::class);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}
}
