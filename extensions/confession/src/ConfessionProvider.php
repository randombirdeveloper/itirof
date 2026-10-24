<?php

declare(strict_types=1);

namespace Extensions\Confession;

use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use Extensions\Confession\Listeners\ConfessionComponentDataListener;
use Extensions\Confession\Repositories\AppealRepository;
use Extensions\Confession\Repositories\AuthorRoleRepository;
use Extensions\Confession\Repositories\CategoryRepository;
use Extensions\Confession\Repositories\CommentRepository;
use Extensions\Confession\Repositories\ConfessionRepository;
use Extensions\Confession\Repositories\FaqRepository;
use Extensions\Confession\Repositories\KvkkMatrixRepository;
use Extensions\Confession\Repositories\ReactionRepository;
use Extensions\Confession\Repositories\SettingRepository;
use Extensions\Confession\Repositories\TagRepository;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;

final class ConfessionProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Confession';
    public const string VENDOR_NAMESPACE = 'vendor/confession';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(SettingRepository::class);
        $container->singleton(CategoryRepository::class);
        $container->singleton(AuthorRoleRepository::class);
        $container->singleton(TagRepository::class);
        $container->singleton(ConfessionRepository::class);
        $container->singleton(CommentRepository::class);
        $container->singleton(ReactionRepository::class);
        $container->singleton(AppealRepository::class);
        $container->singleton(FaqRepository::class);
        $container->singleton(KvkkMatrixRepository::class);
        $container->singleton(ConfessionDatabaseSeeder::class);
        $container->singleton(ConfessionComponentDataListener::class);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}
}
