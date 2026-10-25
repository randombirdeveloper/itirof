<?php

declare(strict_types=1);

namespace Tests\Unit\Extensions;

use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\AdminNavGroup;
use App\Enums\AdminPageName;
use App\Enums\AdminSidebarState;
use App\Enums\HttpMethod;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\MiddlewareGroup;
use App\Enums\PermissionKey;
use App\Enums\RouteName;
use App\Enums\SessionKey;
use App\Extensions\AdminNavigationRegistry;
use App\Extensions\AdminNavItem;
use App\Http\Routing\RouteDefinition;
use App\Kernel\Application;
use App\View\Admin\AdminSidebarRenderer;
use App\View\TwigRenderer;
use PHPUnit\Framework\TestCase;

final class AdminNavigationAndSidebarRendererTest extends TestCase
{
    public function test_registry_sorts_by_group_and_order_and_removes_by_extension(): void
    {
        $registry = new AdminNavigationRegistry();

        $registry->register(new AdminNavItem(
            key: 'ext.second',
            pageName: 'ext.second.page',
            routeName: 'ext.second.route',
            labelKey: 'ext.second.label',
            iconClass: 'fa-solid fa-puzzle-piece',
            group: AdminNavGroup::EXTENSIONS,
            order: 20,
            extensionNamespace: 'Extensions\\Alpha',
        ));

        $registry->register(new AdminNavItem(
            key: 'core.dashboard',
            pageName: AdminPageName::DASHBOARD,
            routeName: RouteName::ADMIN_DASHBOARD,
            labelKey: AdminPageName::DASHBOARD->label(),
            iconClass: 'fa-solid fa-gauge-high',
            group: AdminNavGroup::OVERVIEW,
            order: 10,
        ));

        $registry->register(new AdminNavItem(
            key: 'ext.first',
            pageName: 'ext.first.page',
            routeName: 'ext.first.route',
            labelKey: 'ext.first.label',
            iconClass: 'fa-solid fa-bars',
            group: AdminNavGroup::CONTENT,
            order: 5,
            extensionNamespace: 'Extensions\\Alpha',
        ));

        $items = $registry->all();
        self::assertCount(3, $items);
        self::assertInstanceOf(AdminNavItem::class, $items[0]);
        self::assertInstanceOf(AdminNavItem::class, $items[1]);
        self::assertInstanceOf(AdminNavItem::class, $items[2]);
        self::assertSame('core.dashboard', $items[0]->key);
        self::assertSame('ext.first', $items[1]->key);
        self::assertSame('ext.second', $items[2]->key);

        self::assertSame($items[1], $registry->find('ext.first'));
        $registry->removeByExtension('Extensions\\Alpha');

        $remaining = $registry->all();
        self::assertCount(1, $remaining);
        self::assertInstanceOf(AdminNavItem::class, $remaining[0]);
        self::assertSame('core.dashboard', $remaining[0]->key);
        self::assertNull($registry->find('ext.first'));
    }

    public function test_sidebar_renderer_filters_by_rbac_matches_page_name_and_renders_three_states(): void
    {
        $app = new Application();
        $app->boot();

        $router = $app->container()->get(RouterInterface::class);
        self::assertInstanceOf(RouterInterface::class, $router);
        $router->add(new RouteDefinition(
            name: RouteName::ADMIN_DASHBOARD,
            method: HttpMethod::GET,
            slugKey: LangKey::ROUTE_ADMIN_DASHBOARD,
            controller: 'App\\Controllers\\SystemController',
            action: 'home',
            group: MiddlewareGroup::WEB,
            localized: true,
            isAdmin: true,
            pageName: AdminPageName::DASHBOARD->value,
        ));
        $router->add(new RouteDefinition(
            name: RouteName::ADMIN_USERS,
            method: HttpMethod::GET,
            slugKey: LangKey::ROUTE_ADMIN_USERS,
            controller: 'App\\Controllers\\SystemController',
            action: 'home',
            group: MiddlewareGroup::WEB,
            localized: true,
            isAdmin: true,
            pageName: AdminPageName::USERS->value,
        ));
        $router->add(new RouteDefinition(
            name: RouteName::ADMIN_ROLES,
            method: HttpMethod::GET,
            slugKey: LangKey::ROUTE_ADMIN_ROLES,
            controller: 'App\\Controllers\\SystemController',
            action: 'home',
            group: MiddlewareGroup::WEB,
            localized: true,
            isAdmin: true,
            pageName: AdminPageName::ROLES->value,
        ));

        $registry = $app->container()->get(AdminNavigationRegistryInterface::class);
        self::assertInstanceOf(AdminNavigationRegistryInterface::class, $registry);

        $registry->register(new AdminNavItem(
            key: 'dashboard',
            pageName: AdminPageName::DASHBOARD,
            routeName: RouteName::ADMIN_DASHBOARD,
            labelKey: AdminPageName::DASHBOARD->label(),
            iconClass: 'fa-solid fa-gauge-high',
            group: AdminNavGroup::OVERVIEW,
            order: 10,
            permission: PermissionKey::ADMIN_ACCESS,
        ));

        $registry->register(new AdminNavItem(
            key: 'users',
            pageName: AdminPageName::USERS,
            routeName: RouteName::ADMIN_USERS,
            labelKey: AdminPageName::USERS->label(),
            iconClass: 'fa-solid fa-users',
            group: AdminNavGroup::ACCESS,
            order: 10,
            permission: PermissionKey::USER_VIEW,
            children: [
                new AdminNavItem(
                    key: 'roles',
                    pageName: AdminPageName::ROLES,
                    routeName: RouteName::ADMIN_ROLES,
                    labelKey: AdminPageName::ROLES->label(),
                    iconClass: 'fa-solid fa-user-shield',
                    group: AdminNavGroup::ACCESS,
                    order: 20,
                    permission: PermissionKey::USER_VIEW,
                ),
            ],
        ));

        $registry->register(new AdminNavItem(
            key: 'audit',
            pageName: AdminPageName::AUDIT_LOGS,
            routeName: RouteName::ADMIN_AUDIT_LOGS,
            labelKey: AdminPageName::AUDIT_LOGS->label(),
            iconClass: 'fa-solid fa-clipboard-list',
            group: AdminNavGroup::ACCESS,
            order: 30,
            permission: PermissionKey::AUDIT_VIEW,
        ));

        $authorizer = new class implements AuthorizerInterface {
            public function can(int $userId, PermissionKey|string $permission): bool
            {
                $key = $permission instanceof PermissionKey ? $permission->value : $permission;

                return $userId === 7 && in_array($key, [PermissionKey::ADMIN_ACCESS->value, PermissionKey::USER_VIEW->value], true);
            }

            public function assertCan(int $userId, PermissionKey|string $permission): void {}

            public function owns(int $actorId, int $ownerId): bool
            {
                return $actorId === $ownerId;
            }

            public function assertOwnsOrCan(int $actorId, int $ownerId, PermissionKey|string $permission): void {}

            public function assignRole(int $actorId, int $targetUserId, string $roleSlug): void {}

            public function invalidateUser(int $userId): void {}
        };

        $translator = $app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $twig = $app->container()->get(TwigRenderer::class);
        self::assertInstanceOf(TwigRenderer::class, $twig);

        $session = $app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $session->start();
        $session->set(SessionKey::USER_ID, 7);

        $renderer = new AdminSidebarRenderer($registry, $router, $translator, $twig, $authorizer, $session);
        $twig->setAdminSidebarRenderer(
            static fn(string $activePage = '', string $state = 'expanded'): string => $renderer->render($activePage, $state),
        );

        $context = $renderer->buildContext(AdminPageName::ROLES->value, AdminSidebarState::ICONS_ONLY->value);
        self::assertSame('icons', $context['sidebar_state']);
        $groups = $context['groups'] ?? null;
        self::assertIsArray($groups);
        self::assertCount(2, $groups);

        $accessGroup = $groups[1] ?? null;
        self::assertIsArray($accessGroup);
        $groupItems = $accessGroup['items'] ?? null;
        self::assertIsArray($groupItems);
        self::assertCount(1, $groupItems);
        $firstItem = $groupItems[0] ?? null;
        self::assertIsArray($firstItem);
        self::assertSame('users', $firstItem['key'] ?? null);
        self::assertTrue($firstItem['active'] ?? false);
        $childItems = $firstItem['children'] ?? null;
        self::assertIsArray($childItems);
        $firstChild = $childItems[0] ?? null;
        self::assertIsArray($firstChild);
        self::assertTrue($firstChild['active'] ?? false);
        self::assertSame('/tr/yonetim/kullanicilar', $firstItem['url'] ?? null);

        $htmlIcons = $renderer->render(AdminPageName::ROLES->value, AdminSidebarState::ICONS_ONLY->value);
        self::assertStringContainsString('data-sidebar-state="icons"', $htmlIcons);
        self::assertStringContainsString('data-admin-page="admin.roles"', $htmlIcons);
        self::assertStringContainsString('aria-current="page"', $htmlIcons);
        self::assertStringNotContainsString('data-admin-page="admin.audit_logs"', $htmlIcons);

        $htmlCollapsed = $renderer->render(AdminPageName::DASHBOARD->value, AdminSidebarState::COLLAPSED->value);
        self::assertStringContainsString('data-sidebar-state="collapsed"', $htmlCollapsed);
    }
}
