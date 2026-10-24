<?php

declare(strict_types=1);

namespace App\Kernel\Providers;

use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\ConnectionInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionRepositoryInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\ServiceProviderInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Database\SchemaBuilder;
use App\Database\SeederRunner;
use App\Entities\BaseEntity;
use App\Repositories\ExtensionRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;

final class DatabaseServiceProvider implements ServiceProviderInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->singleton(ConnectionManager::class, static function (ContainerInterface $c): ConnectionManager {
            $config = $c->get(ConfigInterface::class);

            return new ConnectionManager($config instanceof ConfigInterface ? $config : new ConfigRepository());
        });
        $container->singleton(ConnectionInterface::class, ConnectionManager::class);

        $container->singleton(SchemaBuilder::class);
        $container->singleton(MigrationRunner::class);
        $container->singleton(SeederRunner::class);

        $container->singleton(UserRepository::class);
        $container->singleton(UserRepositoryInterface::class, UserRepository::class);

        $container->singleton(RoleRepository::class);
        $container->singleton(RoleRepositoryInterface::class, RoleRepository::class);

        $container->singleton(PermissionRepository::class);
        $container->singleton(PermissionRepositoryInterface::class, PermissionRepository::class);

        $container->singleton(ExtensionRepository::class);
        $container->singleton(ExtensionRepositoryInterface::class, ExtensionRepository::class);
    }

    public function boot(ContainerInterface $container): void
    {
        $connection = $container->get(ConnectionInterface::class);
        if ($connection instanceof ConnectionInterface) {
            BaseEntity::setConnection($connection);
        }
    }
}
