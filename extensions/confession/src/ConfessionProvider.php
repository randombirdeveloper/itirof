<?php

declare(strict_types=1);

namespace Extensions\Confession;

use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\PropOptionsSourceInterface;
use App\Contracts\ThemeComponentRegistryInterface;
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
use Extensions\Confession\Services\AppealService;
use Extensions\Confession\Services\CategoryOptionsSource;
use Extensions\Confession\Services\CommentService;
use Extensions\Confession\Services\ConfessionService;
use Extensions\Confession\Services\FaqGroupOptionsSource;
use Extensions\Confession\Services\FaqService;
use Extensions\Confession\Services\ReactionService;
use Extensions\Confession\Services\SettingService;
use Extensions\Confession\Services\StoryService;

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
        $container->singleton(SettingService::class);
        $container->singleton(ConfessionService::class);
        $container->singleton(StoryService::class);
        $container->singleton(CommentService::class);
        $container->singleton(ReactionService::class);
        $container->singleton(AppealService::class);
        $container->singleton(FaqService::class);
        $container->singleton(CategoryOptionsSource::class);
        $container->singleton(FaqGroupOptionsSource::class);
        $container->singleton(ConfessionDatabaseSeeder::class);
        $container->singleton(ConfessionComponentDataListener::class);

        $container->tag(PropOptionsSourceInterface::class, [
            CategoryOptionsSource::class,
            FaqGroupOptionsSource::class,
        ]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $registry = $container->get(ThemeComponentRegistryInterface::class);
        $catSource = $container->get(CategoryOptionsSource::class);
        $faqSource = $container->get(FaqGroupOptionsSource::class);

        if ($registry instanceof ThemeComponentRegistryInterface) {
            if ($catSource instanceof PropOptionsSourceInterface) {
                $registry->registerOptionsSource(self::EXTENSION_NAMESPACE, $catSource);
            }
            if ($faqSource instanceof PropOptionsSourceInterface) {
                $registry->registerOptionsSource(self::EXTENSION_NAMESPACE, $faqSource);
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}
}
