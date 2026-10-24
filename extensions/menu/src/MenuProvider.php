<?php

declare(strict_types=1);

namespace Extensions\Menu;

use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;

final class MenuProvider implements ExtensionProviderInterface
{
    public function register(ContainerInterface $container): void {}

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}
}
