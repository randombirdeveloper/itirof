<?php

declare(strict_types=1);

namespace App\Kernel\Providers;

use App\Config\ConfigRepository;
use App\Contracts\AuditLogRepositoryInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ConnectionInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionRepositoryInterface;
use App\Contracts\PasswordResetRepositoryInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RememberTokenRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\ServiceProviderInterface;
use App\Contracts\SiteContextInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\EntitySchemaSynchronizer;
use App\Database\MigrationRunner;
use App\Database\SchemaBuilder;
use App\Database\SeederRunner;
use App\Entities\BaseEntity;
use App\Repositories\AuditLogRepository;
use App\Repositories\ExtensionRepository;
use App\Repositories\MigrationRepository;
use App\Repositories\PasswordResetRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\RememberTokenRepository;
use App\Repositories\RolePermissionRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Repositories\UserRoleRepository;

final class DatabaseServiceProvider implements ServiceProviderInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->singleton(ConnectionManager::class, static function (ContainerInterface $c): ConnectionManager {
            $config = $c->get(ConfigInterface::class);
            $siteContext = $c->has(SiteContextInterface::class) ? $c->get(SiteContextInterface::class) : null;

            return new ConnectionManager(
                $config instanceof ConfigInterface ? $config : new ConfigRepository(),
                $siteContext instanceof SiteContextInterface ? $siteContext : null,
            );
        });
        $container->singleton(ConnectionInterface::class, ConnectionManager::class);

        $container->singleton(SchemaBuilder::class);
        $container->singleton(MigrationRepository::class);
        $container->singleton(MigrationRunner::class);
        $container->singleton(EntitySchemaSynchronizer::class);
        $container->singleton(SeederRunner::class);

        $container->singleton(UserRoleRepository::class);
        $container->singleton(RolePermissionRepository::class);

        $container->singleton(UserRepository::class);
        $container->singleton(UserRepositoryInterface::class, UserRepository::class);

        $container->singleton(RoleRepository::class);
        $container->singleton(RoleRepositoryInterface::class, RoleRepository::class);

        $container->singleton(PermissionRepository::class);
        $container->singleton(PermissionRepositoryInterface::class, PermissionRepository::class);

        $container->singleton(ExtensionRepository::class);
        $container->singleton(ExtensionRepositoryInterface::class, ExtensionRepository::class);

        $container->singleton(AuditLogRepository::class);
        $container->singleton(AuditLogRepositoryInterface::class, AuditLogRepository::class);

        $container->singleton(PasswordResetRepository::class);
        $container->singleton(PasswordResetRepositoryInterface::class, PasswordResetRepository::class);

        $container->singleton(RememberTokenRepository::class);
        $container->singleton(RememberTokenRepositoryInterface::class, RememberTokenRepository::class);
    }

    public function boot(ContainerInterface $container): void
    {
        $connection = $container->get(ConnectionInterface::class);
        if ($connection instanceof ConnectionInterface) {
            BaseEntity::setConnection($connection);
        }
    }
}
