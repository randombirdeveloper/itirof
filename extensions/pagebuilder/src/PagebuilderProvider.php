<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\AssetLoaderInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Enums\AdminNavGroup;
use App\Enums\HttpMethod;
use App\Enums\MiddlewareGroup;
use App\Extensions\AdminNavItem;
use App\Extensions\ComponentDefinition;
use App\Http\Routing\RouteDefinition;
use Extensions\Pagebuilder\Controllers\PagebuilderAdminController;
use Extensions\Pagebuilder\Enums\PagebuilderLang;
use Extensions\Pagebuilder\Enums\PagebuilderPermission;
use Extensions\Pagebuilder\Enums\PagebuilderRoute;
use Extensions\Pagebuilder\Listeners\LayoutSlotListener;
use Extensions\Pagebuilder\Repositories\LayoutRepository;
use Extensions\Pagebuilder\Repositories\LayoutVersionRepository;
use Extensions\Pagebuilder\Services\LayoutEditorService;
use Extensions\Pagebuilder\Services\LayoutRenderer;
use Extensions\Pagebuilder\Services\LayoutService;
use Extensions\Pagebuilder\Services\MissingComponentReporter;
use Extensions\Pagebuilder\Services\NodeTreeMover;
use Extensions\Pagebuilder\Services\NodeTreeValidator;
use Extensions\Pagebuilder\Services\PagebuilderPrimitives;

final class PagebuilderProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Pagebuilder';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(LayoutRepository::class);
        $container->singleton(LayoutVersionRepository::class);
        $container->singleton(PagebuilderPrimitives::class);
        $container->singleton(NodeTreeValidator::class);
        $container->singleton(NodeTreeMover::class);
        $container->singleton(LayoutService::class);
        $container->singleton(LayoutRenderer::class);
        $container->singleton(LayoutSlotListener::class);
        $container->singleton(MissingComponentReporter::class);
        $container->singleton(LayoutEditorService::class);
        $container->singleton(PagebuilderAdminController::class);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $registry = $container->get(ThemeComponentRegistryInterface::class);
        $primitives = $container->get(PagebuilderPrimitives::class);
        if ($registry instanceof ThemeComponentRegistryInterface && $primitives instanceof PagebuilderPrimitives) {
            foreach ($primitives->definitions() as $definition) {
                if ($definition instanceof ComponentDefinition) {
                    $registry->registerExtension(self::EXTENSION_NAMESPACE, $definition);
                }
            }
        }

        $router = $container->get(RouterInterface::class);
        if ($router instanceof RouterInterface) {
            $this->registerRoutes($router);
        }

        if ($container->has(AdminNavigationRegistryInterface::class)) {
            $adminNav = $container->get(AdminNavigationRegistryInterface::class);
            if ($adminNav instanceof AdminNavigationRegistryInterface) {
                $adminNav->register(new AdminNavItem(
                    key: 'ext.pagebuilder',
                    pageName: PagebuilderRoute::ADMIN_INDEX,
                    routeName: PagebuilderRoute::ADMIN_INDEX,
                    labelKey: PagebuilderLang::UI_TITLE->value,
                    iconClass: PagebuilderRoute::ADMIN_INDEX->icon(),
                    group: AdminNavGroup::CONTENT,
                    order: 20,
                    permission: PagebuilderPermission::VIEW,
                    extensionNamespace: self::EXTENSION_NAMESPACE,
                    translationNamespace: 'vendor/pagebuilder',
                ));
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $assets = $container->get(AssetLoaderInterface::class);
        if ($assets instanceof AssetLoaderInterface) {
            $assets->removeByExtension(self::EXTENSION_NAMESPACE);
        }
    }

    private function registerRoutes(RouterInterface $router): void
    {
        $idConstraint = ['id' => '[0-9]+'];
        $nodeConstraints = ['id' => '[0-9]+', 'nodeId' => 'n_[a-f0-9]{12}'];

        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_INDEX, HttpMethod::GET, PagebuilderLang::ROUTE_ADMIN_INDEX, 'index', PagebuilderPermission::VIEW);
        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_STORE, HttpMethod::POST, PagebuilderLang::ROUTE_ADMIN_STORE, 'store', PagebuilderPermission::EDIT);
        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_EDITOR, HttpMethod::GET, PagebuilderLang::ROUTE_ADMIN_EDITOR, 'editor', PagebuilderPermission::VIEW, $idConstraint);
        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_NODE_ADD, HttpMethod::POST, PagebuilderLang::ROUTE_ADMIN_NODE_ADD, 'addNode', PagebuilderPermission::EDIT, $idConstraint);
        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_NODE_UPDATE, HttpMethod::POST, PagebuilderLang::ROUTE_ADMIN_NODE_UPDATE, 'updateNodeProps', PagebuilderPermission::EDIT, $nodeConstraints);
        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_NODE_MOVE, HttpMethod::POST, PagebuilderLang::ROUTE_ADMIN_NODE_MOVE, 'moveNode', PagebuilderPermission::EDIT, $idConstraint);
        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_NODE_DELETE, HttpMethod::POST, PagebuilderLang::ROUTE_ADMIN_NODE_DELETE, 'deleteNode', PagebuilderPermission::EDIT, $nodeConstraints);
        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_SAVE_DRAFT, HttpMethod::POST, PagebuilderLang::ROUTE_ADMIN_SAVE_DRAFT, 'saveDraft', PagebuilderPermission::EDIT, $idConstraint);
        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_PUBLISH, HttpMethod::POST, PagebuilderLang::ROUTE_ADMIN_PUBLISH, 'publish', PagebuilderPermission::PUBLISH, $idConstraint);
        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_ROLLBACK, HttpMethod::POST, PagebuilderLang::ROUTE_ADMIN_ROLLBACK, 'rollback', PagebuilderPermission::EDIT, $idConstraint);
        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_VERSIONS, HttpMethod::GET, PagebuilderLang::ROUTE_ADMIN_VERSIONS, 'versions', PagebuilderPermission::VIEW, $idConstraint);
        $this->addAdminRoute($router, PagebuilderRoute::ADMIN_PREVIEW, HttpMethod::GET, PagebuilderLang::ROUTE_ADMIN_PREVIEW, 'preview', PagebuilderPermission::VIEW, $idConstraint);
    }

    private function addAdminRoute(
        RouterInterface $router,
        PagebuilderRoute $name,
        HttpMethod $method,
        PagebuilderLang $slugKey,
        string $action,
        PagebuilderPermission $permission,
        array $constraints = [],
    ): void {
        $router->add(new RouteDefinition(
            name: $name->value,
            method: $method,
            slugKey: $slugKey->value,
            controller: PagebuilderAdminController::class,
            action: $action,
            group: MiddlewareGroup::WEB,
            constraints: $constraints,
            localized: true,
            permission: $permission->value,
            extensionNamespace: self::EXTENSION_NAMESPACE,
            isAdmin: true,
            pageName: PagebuilderRoute::ADMIN_INDEX->value,
        ));
    }
}
