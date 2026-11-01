<?php

declare(strict_types=1);

namespace Extensions\Poll;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\PropOptionsSourceInterface;
use App\Contracts\RouterInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Enums\AdminNavGroup;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Hooks\HookContext;
use App\Http\Routing\RouteDefinition;
use Extensions\Poll\Controllers\PollActionController;
use Extensions\Poll\Controllers\PollAdminController;
use Extensions\Poll\Enums\PollHook;
use Extensions\Poll\Enums\PollLang;
use Extensions\Poll\Enums\PollPermission;
use Extensions\Poll\Enums\PollRoute;
use Extensions\Poll\Listeners\PollComponentDataListener;
use Extensions\Poll\Listeners\PollConfessionHookListener;
use Extensions\Poll\Repositories\PollOptionRepository;
use Extensions\Poll\Repositories\PollOptionTranslationRepository;
use Extensions\Poll\Repositories\PollRepository;
use Extensions\Poll\Repositories\PollTranslationRepository;
use Extensions\Poll\Repositories\PollVoteRepository;
use Extensions\Poll\Seeders\PollDatabaseSeeder;
use Extensions\Poll\Services\PollAdminService;
use Extensions\Poll\Services\PollOptionsSource;
use Extensions\Poll\Services\PollService;

final class PollProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Poll';
    public const string VENDOR_NAMESPACE = 'vendor/poll';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(PollRepository::class);
        $container->singleton(PollTranslationRepository::class);
        $container->singleton(PollOptionRepository::class);
        $container->singleton(PollOptionTranslationRepository::class);
        $container->singleton(PollVoteRepository::class);
        $container->singleton(PollService::class);
        $container->singleton(PollAdminService::class);
        $container->singleton(PollOptionsSource::class);
        $container->singleton(PollComponentDataListener::class);
        $container->singleton(PollConfessionHookListener::class);
        $container->singleton(PollActionController::class);
        $container->singleton(PollAdminController::class);
        $container->singleton(PollDatabaseSeeder::class);
        $container->singleton(\Extensions\Poll\Scheduling\CloseExpiredPollsTask::class);

        $container->tag(PropOptionsSourceInterface::class, [PollOptionsSource::class]);
        $container->tag(\App\Contracts\SeederInterface::class, [PollDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $registry = $container->get(ThemeComponentRegistryInterface::class);
        $optionsSource = $container->get(PollOptionsSource::class);
        if ($registry instanceof ThemeComponentRegistryInterface && $optionsSource instanceof PollOptionsSource) {
            $registry->registerOptionsSource(self::EXTENSION_NAMESPACE, $optionsSource);
        }

        if ($container->has(\App\Contracts\SchedulerInterface::class)) {
            $scheduler = $container->get(\App\Contracts\SchedulerInterface::class);
            $task = $container->get(\Extensions\Poll\Scheduling\CloseExpiredPollsTask::class);
            if ($scheduler instanceof \App\Contracts\SchedulerInterface && $task instanceof \Extensions\Poll\Scheduling\CloseExpiredPollsTask) {
                $scheduler->register($task);
            }
        }

        $hooks->addAction(
            PollHook::CONFESSION_COMPOSER_FIELDS->value,
            static function (HookContext $ctx) use ($container): string {
                $listener = $container->get(PollConfessionHookListener::class);

                return $listener instanceof PollConfessionHookListener ? $listener->renderComposerFields($ctx) : '';
            },
            20,
            self::EXTENSION_NAMESPACE,
        );
        $hooks->addAction(
            PollHook::CONFESSION_CARD_POLL->value,
            static function (HookContext $ctx) use ($container): string {
                $listener = $container->get(PollConfessionHookListener::class);

                return $listener instanceof PollConfessionHookListener ? $listener->renderConfessionPoll($ctx, false) : '';
            },
            20,
            self::EXTENSION_NAMESPACE,
        );
        $hooks->addAction(
            PollHook::CONFESSION_DETAIL_POLL->value,
            static function (HookContext $ctx) use ($container): string {
                $listener = $container->get(PollConfessionHookListener::class);

                return $listener instanceof PollConfessionHookListener ? $listener->renderConfessionPoll($ctx, true) : '';
            },
            20,
            self::EXTENSION_NAMESPACE,
        );
        $hooks->addFilter(
            PollHook::CONFESSION_CREATED->value,
            static function (mixed $val, HookContext $ctx) use ($container): mixed {
                $listener = $container->get(PollConfessionHookListener::class);

                return $listener instanceof PollConfessionHookListener ? $listener->handleConfessionCreated($val, $ctx) : $val;
            },
            20,
            self::EXTENSION_NAMESPACE,
        );
        $hooks->addAction(
            'confession.feed_loaded',
            static function (HookContext $ctx) use ($container): void {
                $listener = $container->get(PollConfessionHookListener::class);
                if ($listener instanceof PollConfessionHookListener) {
                    $listener->handleFeedLoaded(null, $ctx);
                }
            },
            20,
            self::EXTENSION_NAMESPACE,
        );

        $router = $container->get(RouterInterface::class);
        if ($router instanceof RouterInterface) {
            $this->registerRoutes($router);
        }

        if ($container->has(AdminNavigationRegistryInterface::class)) {
            $adminNav = $container->get(AdminNavigationRegistryInterface::class);
            if ($adminNav instanceof AdminNavigationRegistryInterface) {
                $adminNav->register(new AdminNavItem(
                    key: 'ext.poll',
                    pageName: PollRoute::ADMIN_INDEX,
                    routeName: PollRoute::ADMIN_INDEX,
                    labelKey: PollLang::UI_TITLE->value,
                    iconClass: PollRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::COMMUNITY,
                    order: 25,
                    permission: PollPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: self::VENDOR_NAMESPACE,
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function registerRoutes(RouterInterface $router): void
    {
        $router->add(new RouteDefinition(
            name: PollRoute::VOTE->value,
            method: HttpMethod::POST,
            slugKey: PollLang::ROUTE_VOTE->value,
            controller: PollActionController::class,
            action: 'vote',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $this->addAdminRoute($router, PollRoute::ADMIN_INDEX, HttpMethod::GET, PollLang::ROUTE_ADMIN_INDEX, 'index', PollPermission::VIEW);
        $this->addAdminRoute($router, PollRoute::ADMIN_STORE, HttpMethod::POST, PollLang::ROUTE_ADMIN_STORE, 'store', PollPermission::MANAGE);
        $this->addAdminRoute($router, PollRoute::ADMIN_STATUS, HttpMethod::POST, PollLang::ROUTE_ADMIN_STATUS, 'updateStatus', PollPermission::MANAGE);
        $this->addAdminRoute($router, PollRoute::ADMIN_DELETE, HttpMethod::POST, PollLang::ROUTE_ADMIN_DELETE, 'delete', PollPermission::MANAGE);
    }

    private function addAdminRoute(
        RouterInterface $router,
        PollRoute $name,
        HttpMethod $method,
        PollLang $slugKey,
        string $action,
        PollPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: PollAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: PollRoute::ADMIN_INDEX->value,
        ));
    }
}
