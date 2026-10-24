<?php

declare(strict_types=1);

namespace App\Contracts;

interface ExtensionProviderInterface
{
    public function register(ContainerInterface $container): void;

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void;

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void;
}
