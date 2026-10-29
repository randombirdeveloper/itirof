<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SessionInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\SessionKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class AdminPanelCoreFeatureTest extends TestCase
{
    private Application $app;
    private HttpKernelInterface $kernel;
    private SessionInterface $session;
    private CsrfGuardInterface $csrf;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        BaseEntity::setConnection($conn);

        $runner = $this->app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $coreMigrations = FileConfig::resolve(FileConfig::MIGRATIONS);
        if ($conn->driver() !== 'sqlite') {
            $runner->rollback($coreMigrations);
        }
        $runner->migrate($coreMigrations);

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);
        $this->kernel = $kernel;

        $session = $this->app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $this->session = $session;

        $csrf = $this->app->container()->get(CsrfGuardInterface::class);
        self::assertInstanceOf(CsrfGuardInterface::class, $csrf);
        $this->csrf = $csrf;
    }

    public function test_core_admin_rbac_csrf_and_unknown_field_guards(): void
    {
        $trRootRedirect = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/tr/yonetim')));
        self::assertSame(HttpStatus::FOUND->value, $trRootRedirect->getStatusCode());
        self::assertSame('/tr/yonetim/oturum-ac', $trRootRedirect->getHeaderLine('Location'));

        $enRootRedirect = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin')));
        self::assertSame(HttpStatus::FOUND->value, $enRootRedirect->getStatusCode());
        self::assertSame('/en/admin/sign-in', $enRootRedirect->getHeaderLine('Location'));

        $unauth = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/dashboard')));
        self::assertSame(HttpStatus::UNAUTHORIZED->value, $unauth->getStatusCode());

        $htmlUnauth = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/tr/yonetim/panel'), ['Accept' => 'text/html']));
        self::assertSame(HttpStatus::UNAUTHORIZED->value, $htmlUnauth->getStatusCode());
        self::assertStringContainsString('text/html', $htmlUnauth->getHeaderLine('Content-Type'));
        $htmlUnauthBody = (string) $htmlUnauth->getBody();
        self::assertStringContainsString('data-error-status="401"', $htmlUnauthBody);
        self::assertStringContainsString('data-dialog-open="themeWidget"', $htmlUnauthBody);
        self::assertStringContainsString('data-module="ThemeToggle"', $htmlUnauthBody);

        $htmlNotFound = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/tr/olmayan-sayfa'), ['Accept' => 'text/html']));
        self::assertSame(HttpStatus::NOT_FOUND->value, $htmlNotFound->getStatusCode());
        $htmlNotFoundBody = (string) $htmlNotFound->getBody();
        self::assertStringContainsString('data-error-status="404"', $htmlNotFoundBody);
        self::assertStringContainsString('data-dialog-open="themeWidget"', $htmlNotFoundBody);

        $dashboardOnlyUser = $this->createUserWithPermissions('dash@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
        ]);
        $this->loginAs($dashboardOnlyUser);

        $authRootRedirect = $this->get('/en/admin');
        self::assertSame(HttpStatus::FOUND->value, $authRootRedirect->getStatusCode());
        self::assertSame('/en/admin/dashboard', $authRootRedirect->getHeaderLine('Location'));

        $hooks = $this->app->container()->get(\App\Contracts\HookDispatcherInterface::class);
        if ($hooks instanceof \App\Contracts\HookDispatcherInterface) {
            $hooks->addFilter(\App\Enums\HookName::ADMIN_DASHBOARD_WIDGETS, static function (mixed $w): array {
                $list = is_array($w) ? $w : [];
                $list[] = new \App\DTO\Admin\DashboardWidget('allowed_kpi', 'Allowed KPI', 42, \App\Enums\AdminIcon::USERS->value, 'primary', PermissionKey::ADMIN_ACCESS->value);
                $list[] = new \App\DTO\Admin\DashboardWidget('denied_kpi', 'Denied KPI', 99, \App\Enums\AdminIcon::ROLES->value, 'danger', PermissionKey::ROLE_MANAGE->value);
                $list[] = new \App\DTO\Admin\DashboardWidget('empty_perm_kpi', 'No Perm KPI', 7, \App\Enums\AdminIcon::AUDIT_LOGS->value, 'warning', '');

                return $list;
            });
        }

        $dashResp = $this->get('/en/admin/dashboard');
        self::assertSame(HttpStatus::OK->value, $dashResp->getStatusCode());
        $dashHtml = (string) $dashResp->getBody();
        self::assertStringContainsString('data-module="AdminSidebar"', $dashHtml);
        self::assertStringContainsString('data-admin-active-page="admin.dashboard"', $dashHtml);
        self::assertStringContainsString('data-admin-page="admin.dashboard"', $dashHtml);
        self::assertStringContainsString('data-stat-card="allowed_kpi"', $dashHtml);
        self::assertStringNotContainsString('data-stat-card="denied_kpi"', $dashHtml);
        self::assertStringNotContainsString('data-stat-card="empty_perm_kpi"', $dashHtml);
        self::assertStringNotContainsString('data-admin-page="admin.extensions"', $dashHtml);
        self::assertStringNotContainsString('data-admin-page="admin.users"', $dashHtml);

        self::assertSame(HttpStatus::FORBIDDEN->value, $this->get('/en/admin/extensions')->getStatusCode());
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->get('/en/admin/themes')->getStatusCode());
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->get('/en/admin/users')->getStatusCode());
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->get('/en/admin/roles')->getStatusCode());
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->get('/en/admin/audit-logs')->getStatusCode());

        $superAdmin = $this->createUserWithPermissions('super@example.com', array_map(
            static fn(PermissionKey $k): string => $k->value,
            PermissionKey::cases(),
        ));
        $this->loginAs($superAdmin);

        $noCsrfReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/themes/activate')))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withParsedBody(['theme' => 'default', 'context' => 'frontend']);
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->kernel->handle($noCsrfReq)->getStatusCode());

        $unknownField = $this->post('/en/admin/themes/activate', [
            'theme' => 'default',
            'context' => 'frontend',
            'unexpected' => '1',
        ]);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $unknownField->getStatusCode());
    }

    public function test_core_admin_pages_and_actions_in_en_and_tr_with_page_name_active_state(): void
    {
        $targetUser = $this->createUserWithPermissions('member@example.com', []);
        $superAdmin = $this->createUserWithPermissions('root@example.com', array_map(
            static fn(PermissionKey $k): string => $k->value,
            PermissionKey::cases(),
        ));
        $this->loginAs($superAdmin);

        $trDash = $this->get('/tr/yonetim/panel');
        self::assertSame(HttpStatus::OK->value, $trDash->getStatusCode());
        $trDashHtml = (string) $trDash->getBody();
        self::assertStringContainsString('data-sidebar-set="expanded"', $trDashHtml);
        self::assertStringContainsString('data-sidebar-set="icons"', $trDashHtml);
        self::assertStringContainsString('data-sidebar-set="collapsed"', $trDashHtml);
        self::assertStringContainsString('data-set-theme="ocean"', $trDashHtml);
        self::assertStringContainsString('data-set-accent="crimson"', $trDashHtml);

        $extPage = $this->get('/en/admin/extensions');
        self::assertSame(HttpStatus::OK->value, $extPage->getStatusCode());
        self::assertStringContainsString('data-admin-active-page="admin.extensions"', (string) $extPage->getBody());

        foreach (['install', 'attach', 'detach', 'uninstall'] as $op) {
            self::assertSame(HttpStatus::OK->value, $this->post('/en/admin/extensions/action', ['slug' => 'example', 'operation' => $op])->getStatusCode());
        }

        $themesPage = $this->get('/en/admin/themes');
        self::assertSame(HttpStatus::OK->value, $themesPage->getStatusCode());
        self::assertStringContainsString('admin-default', (string) $themesPage->getBody());

        $activateTheme = $this->post('/en/admin/themes/activate', [
            'theme' => 'admin-default',
            'context' => 'admin',
        ]);
        self::assertSame(HttpStatus::OK->value, $activateTheme->getStatusCode());

        $usersPage = $this->get('/en/admin/users');
        self::assertSame(HttpStatus::OK->value, $usersPage->getStatusCode());
        self::assertStringContainsString('member@example.com', (string) $usersPage->getBody());

        $statusUpdate = $this->post('/en/admin/users/status', [
            'user_id' => (int) $targetUser->id(),
            'status' => UserStatus::BANNED->value,
        ]);
        self::assertSame(HttpStatus::OK->value, $statusUpdate->getStatusCode());

        $rolesPage = $this->get('/en/admin/roles');
        self::assertSame(HttpStatus::OK->value, $rolesPage->getStatusCode());

        $auditPage = $this->get('/en/admin/audit-logs');
        self::assertSame(HttpStatus::OK->value, $auditPage->getStatusCode());
        self::assertStringContainsString('user.status_changed', (string) $auditPage->getBody());
    }

    private function get(string $path): ResponseInterface
    {
        $request = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(['sid' => $this->session->id()]);

        return $this->kernel->handle($request);
    }

    private function post(string $path, array $body): ResponseInterface
    {
        $request = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody($body);

        return $this->kernel->handle($request);
    }

    private function createUserWithPermissions(string $email, array $permissionKeys): User
    {
        $auth = $this->app->container()->get(AuthServiceInterface::class);
        self::assertInstanceOf(AuthServiceInterface::class, $auth);
        $users = $this->app->container()->get(UserRepositoryInterface::class);
        self::assertInstanceOf(UserRepositoryInterface::class, $users);
        $roles = $this->app->container()->get(RoleRepositoryInterface::class);
        self::assertInstanceOf(RoleRepositoryInterface::class, $roles);
        $perms = $this->app->container()->get(PermissionRepositoryInterface::class);
        self::assertInstanceOf(PermissionRepositoryInterface::class, $perms);

        $user = $users->save(new User([
            UserColumn::NAME->value => 'Admin Tester',
            UserColumn::EMAIL->value => $email,
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::EN,
        ]));

        $role = $roles->save(new Role([
            RoleColumn::SLUG->value => 'role_' . md5($email),
            RoleColumn::NAME_KEY->value => 'Role',
        ]));

        foreach ($permissionKeys as $key) {
            if (!is_string($key)) {
                continue;
            }
            $perm = $perms->findByKey($key) ?? $perms->save(new Permission([
                PermissionColumn::KEY_NAME->value => $key,
                PermissionColumn::EXTENSION->value => null,
            ]));
            if ($perm->id() !== null && $role->id() !== null) {
                $roles->grantPermission($role->id(), $perm->id());
            }
        }

        if ($user->id() !== null && $role->id() !== null) {
            $users->assignRole($user->id(), $role->id());
        }

        return $user;
    }

    private function loginAs(User $user): void
    {
        $cache = $this->app->container()->get(\App\Contracts\CacheStoreInterface::class);
        if ($cache instanceof \App\Contracts\CacheStoreInterface) {
            $cache->setContext('localhost', Locale::EN);
        }
        $this->session->start();
        $this->session->set(SessionKey::USER_ID, $user->id());
        $this->session->set(SessionKey::LAST_ACTIVE_AT, time());
        $this->session->set(SessionKey::CREATED_AT, time());
        $this->csrf->token();
        if ($cache instanceof \App\Contracts\CacheStoreInterface) {
            $sid = $this->session->id();
            $enSession = $cache->getScoped(\App\Enums\CacheKey::SESSION, $sid);
            $cache->setContext('localhost', Locale::TR);
            if (is_array($enSession)) {
                $cache->setScoped(\App\Enums\CacheKey::SESSION, $sid, $enSession);
            }
            $cache->setContext('localhost', Locale::EN);
        }
    }
}
