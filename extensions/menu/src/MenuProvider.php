<?php

declare(strict_types=1);

namespace Extensions\Menu;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\PropOptionsSourceInterface;
use App\Contracts\RouterInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Enums\AdminNavGroup;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Enums\PropType;
use App\Extensions\AdminNavItem;
use App\Extensions\ComponentDefinition;
use App\Extensions\PropDefinition;
use App\Hooks\HookContext;
use App\Http\Routing\RouteDefinition;
use Extensions\Menu\Controllers\MenuAdminController;
use Extensions\Menu\Enums\MenuHook;
use Extensions\Menu\Enums\MenuLang;
use Extensions\Menu\Enums\MenuOrientation;
use Extensions\Menu\Enums\MenuPermission;
use Extensions\Menu\Enums\MenuRoute;
use Extensions\Menu\Repositories\MenuItemRepository;
use Extensions\Menu\Repositories\MenuItemTranslationRepository;
use Extensions\Menu\Repositories\MenuRepository;
use Extensions\Menu\Services\MenuAdminService;
use Extensions\Menu\Services\MenuOptionsSource;
use Extensions\Menu\Services\MenuRenderer;
use Extensions\Menu\Services\MenuTargetValidator;
use Extensions\Menu\Services\MenuTreeService;

final class MenuProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Menu';
    public const string COMPONENT_NAME = 'menu';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(MenuRepository::class);
        $container->singleton(MenuItemRepository::class);
        $container->singleton(MenuItemTranslationRepository::class);
        $container->singleton(MenuTargetValidator::class);
        $container->singleton(MenuTreeService::class);
        $container->singleton(MenuOptionsSource::class);
        $container->singleton(MenuRenderer::class);
        $container->singleton(MenuAdminService::class);
        $container->singleton(MenuAdminController::class);
        $container->tag(PropOptionsSourceInterface::class, [MenuOptionsSource::class]);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $registry = $container->get(ThemeComponentRegistryInterface::class);
        $optionsSource = $container->get(MenuOptionsSource::class);
        if ($registry instanceof ThemeComponentRegistryInterface && $optionsSource instanceof MenuOptionsSource) {
            $registry->registerOptionsSource(self::EXTENSION_NAMESPACE, $optionsSource);
            $registry->registerExtension(self::EXTENSION_NAMESPACE, $this->menuComponentDefinition());
        }

        $this->registerHookListeners($container, $hooks);

        $router = $container->get(RouterInterface::class);
        if ($router instanceof RouterInterface) {
            $this->registerRoutes($router);
        }

        if ($container->has(AdminNavigationRegistryInterface::class)) {
            $adminNav = $container->get(AdminNavigationRegistryInterface::class);
            if ($adminNav instanceof AdminNavigationRegistryInterface) {
                $adminNav->register(new AdminNavItem(
                    key: 'ext.menu',
                    pageName: MenuRoute::ADMIN_INDEX,
                    routeName: MenuRoute::ADMIN_INDEX,
                    labelKey: MenuLang::UI_TITLE->value,
                    iconClass: MenuRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::CONTENT,
                    order: 10,
                    permission: MenuPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: 'vendor/menu',
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}

    private function registerHookListeners(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $hooks->addAction(
            MenuHook::RENDER->value,
            fn(HookContext $ctx): string => $this->renderHookMenu($container, $ctx),
            10,
            self::EXTENSION_NAMESPACE,
        );

        $hooks->addAction(
            HookName::HEADER_AFTER,
            fn(HookContext $ctx): string => in_array($ctx->get('location', ''), ['desktop', 'mobile'], true)
                ? $this->renderHookMenu($container, $ctx, 'header-main')
                : '',
            10,
            self::EXTENSION_NAMESPACE,
        );

        $hooks->addAction(
            HookName::FOOTER_BEFORE,
            function (HookContext $ctx) use ($container): string {
                $map = ['sections' => 'footer-sections', 'legal' => 'footer-legal', 'contact' => 'footer-contact'];
                $loc = $ctx->get('location', '');
                $slug = is_string($loc) ? ($map[$loc] ?? '') : '';

                return $slug !== '' ? $this->renderHookMenu($container, $ctx, $slug) : '';
            },
            10,
            self::EXTENSION_NAMESPACE,
        );
    }

    private function renderHookMenu(ContainerInterface $container, HookContext $context, string $defaultSlug = ''): string
    {
        $renderer = $container->get(MenuRenderer::class);
        if (!$renderer instanceof MenuRenderer) {
            return '';
        }
        $slug = $context->get('menu', $defaultSlug);
        $orientation = $context->get('orientation', MenuOrientation::HORIZONTAL->value);

        return $renderer->render(
            is_string($slug) ? $slug : '',
            is_string($orientation) ? $orientation : MenuOrientation::HORIZONTAL->value,
        );
    }

    private function registerRoutes(RouterInterface $router): void
    {
        $idConstraint = ['id' => '[0-9]+'];
        $itemConstraints = ['id' => '[0-9]+', 'item_id' => '[0-9]+'];

        $this->addAdminRoute($router, MenuRoute::ADMIN_INDEX, HttpMethod::GET, MenuLang::ROUTE_ADMIN_INDEX, 'index', MenuPermission::VIEW);
        $this->addAdminRoute($router, MenuRoute::ADMIN_STORE, HttpMethod::POST, MenuLang::ROUTE_ADMIN_STORE, 'store', MenuPermission::MANAGE);
        $this->addAdminRoute($router, MenuRoute::ADMIN_EDIT, HttpMethod::GET, MenuLang::ROUTE_ADMIN_EDIT, 'edit', MenuPermission::VIEW, $idConstraint);
        $this->addAdminRoute($router, MenuRoute::ADMIN_RENAME, HttpMethod::POST, MenuLang::ROUTE_ADMIN_RENAME, 'rename', MenuPermission::MANAGE, $idConstraint);
        $this->addAdminRoute($router, MenuRoute::ADMIN_DELETE, HttpMethod::POST, MenuLang::ROUTE_ADMIN_DELETE, 'delete', MenuPermission::MANAGE, $idConstraint);
        $this->addAdminRoute($router, MenuRoute::ADMIN_ITEM_STORE, HttpMethod::POST, MenuLang::ROUTE_ADMIN_ITEM_STORE, 'storeItem', MenuPermission::MANAGE, $idConstraint);
        $this->addAdminRoute($router, MenuRoute::ADMIN_ITEM_UPDATE, HttpMethod::POST, MenuLang::ROUTE_ADMIN_ITEM_UPDATE, 'updateItem', MenuPermission::MANAGE, $itemConstraints);
        $this->addAdminRoute($router, MenuRoute::ADMIN_ITEM_MOVE, HttpMethod::POST, MenuLang::ROUTE_ADMIN_ITEM_MOVE, 'moveItem', MenuPermission::MANAGE, $itemConstraints);
        $this->addAdminRoute($router, MenuRoute::ADMIN_ITEM_DELETE, HttpMethod::POST, MenuLang::ROUTE_ADMIN_ITEM_DELETE, 'deleteItem', MenuPermission::MANAGE, $itemConstraints);
    }

    private function addAdminRoute(
        RouterInterface $router,
        MenuRoute $name,
        HttpMethod $method,
        MenuLang $slugKey,
        string $action,
        MenuPermission $permission,
        array $constraints = [],
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: MenuAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            constraints: $constraints,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: MenuRoute::ADMIN_INDEX->value,
        ));
    }

    private function menuComponentDefinition(): ComponentDefinition
    {
        return new ComponentDefinition(
            name: self::COMPONENT_NAME,
            label: MenuLang::COMPONENT_MENU->value,
            view: MenuRenderer::VIEW_TEMPLATE,
            accepts: [],
            props: [
                'menu' => new PropDefinition(
                    name: 'menu',
                    type: PropType::CHOICE,
                    label: MenuLang::COMPONENT_PROP_MENU->value,
                    required: true,
                    source: MenuOptionsSource::SOURCE_KEY,
                ),
                'orientation' => new PropDefinition(
                    name: 'orientation',
                    type: PropType::ENUM,
                    label: MenuLang::COMPONENT_PROP_ORIENTATION->value,
                    required: false,
                    default: MenuOrientation::HORIZONTAL->value,
                    options: [
                        MenuOrientation::HORIZONTAL->value,
                        MenuOrientation::VERTICAL->value,
                    ],
                ),
            ],
            origin: 'extension.menu',
        );
    }
}
