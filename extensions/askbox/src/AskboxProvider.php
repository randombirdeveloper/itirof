<?php

declare(strict_types=1);

namespace Extensions\Askbox;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SeederInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\Admin\DashboardWidget;
use App\Enums\AdminNavGroup;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use Extensions\Askbox\Controllers\AskboxAdminController;
use Extensions\Askbox\Controllers\AskboxController;
use Extensions\Askbox\Enums\AskboxLang;
use Extensions\Askbox\Enums\AskboxPermission;
use Extensions\Askbox\Enums\AskboxRoute;
use Extensions\Askbox\Repositories\AskboxAnswerRepository;
use Extensions\Askbox\Repositories\AskboxQuestionRepository;
use Extensions\Askbox\Seeders\AskboxDatabaseSeeder;
use Extensions\Askbox\Services\AskboxService;

final class AskboxProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Askbox';
    public const string VENDOR_NAMESPACE = 'vendor/askbox';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(AskboxQuestionRepository::class);
        $container->singleton(AskboxAnswerRepository::class);
        $container->singleton(AskboxService::class);
        $container->singleton(AskboxController::class);
        $container->singleton(AskboxAdminController::class);
        $container->singleton(AskboxDatabaseSeeder::class);

        $container->tag(SeederInterface::class, [AskboxDatabaseSeeder::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addFilter(
            HookName::ADMIN_DASHBOARD_WIDGETS,
            static function (mixed $widgets) use ($container): array {
                $list = is_array($widgets) ? $widgets : [];
                $questions = $container->get(AskboxQuestionRepository::class);
                $answers = $container->get(AskboxAnswerRepository::class);
                $translator = $container->get(TranslatorInterface::class);
                if ($questions instanceof AskboxQuestionRepository && $answers instanceof AskboxAnswerRepository && $translator instanceof TranslatorInterface) {
                    $list[] = new DashboardWidget(
                        key: 'askbox_answers',
                        label: $translator->get(AskboxLang::ADMIN_NAV_LABEL->value, [], null, self::VENDOR_NAMESPACE),
                        value: $questions->count() + $answers->count(),
                        icon: AskboxRoute::ADMIN_INDEX->icon(),
                        permission: AskboxPermission::VIEW->value,
                        priority: 28,
                        extensionNamespace: self::EXTENSION_NAMESPACE,
                    );
                }

                return $list;
            },
            28,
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
                    key: 'ext.askbox',
                    pageName: AskboxRoute::ADMIN_INDEX,
                    routeName: AskboxRoute::ADMIN_INDEX,
                    labelKey: AskboxLang::ADMIN_NAV_LABEL->value,
                    iconClass: AskboxRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::COMMUNITY,
                    order: 28,
                    permission: AskboxPermission::VIEW,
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
            name: AskboxRoute::INDEX->value,
            method: HttpMethod::GET,
            slugKey: AskboxLang::ROUTE_INDEX->value,
            controller: AskboxController::class,
            action: 'index',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));
        $router->add(new RouteDefinition(
            name: AskboxRoute::ANSWER->value,
            method: HttpMethod::POST,
            slugKey: AskboxLang::ROUTE_ANSWER->value,
            controller: AskboxController::class,
            action: 'submitAnswer',
            group: MiddlewareGroup::WEB,
            localized: true,
            extensionNamespace: self::EXTENSION_NAMESPACE,
        ));

        $this->addAdminRoute($router, AskboxRoute::ADMIN_INDEX, HttpMethod::GET, AskboxLang::ROUTE_ADMIN_INDEX, 'index', AskboxPermission::VIEW);
        $this->addAdminRoute($router, AskboxRoute::ADMIN_STORE, HttpMethod::POST, AskboxLang::ROUTE_ADMIN_STORE, 'store', AskboxPermission::MANAGE);
        $this->addAdminRoute($router, AskboxRoute::ADMIN_TOGGLE, HttpMethod::POST, AskboxLang::ROUTE_ADMIN_TOGGLE, 'toggle', AskboxPermission::MANAGE);
        $this->addAdminRoute($router, AskboxRoute::ADMIN_UPDATE, HttpMethod::POST, AskboxLang::ROUTE_ADMIN_UPDATE, 'update', AskboxPermission::MANAGE);
        $this->addAdminRoute($router, AskboxRoute::ADMIN_DELETE, HttpMethod::POST, AskboxLang::ROUTE_ADMIN_DELETE, 'delete', AskboxPermission::MANAGE);
    }

    private function addAdminRoute(
        RouterInterface $router,
        AskboxRoute $name,
        HttpMethod $method,
        AskboxLang $slugKey,
        string $action,
        AskboxPermission $permission,
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: AskboxAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: AskboxRoute::ADMIN_INDEX->value,
        ));
    }
}
