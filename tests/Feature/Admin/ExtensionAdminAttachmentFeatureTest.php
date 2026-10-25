<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Config\FileConfig;
use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CacheStoreInterface;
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
use App\Enums\CacheKey;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\SessionKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Extensions\ExtensionManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use Extensions\Confession\Enums\ConfessionPermission;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use Extensions\Menu\Enums\MenuPermission;
use Extensions\Pagebuilder\Enums\PagebuilderPermission;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class ExtensionAdminAttachmentFeatureTest extends TestCase
{
    private Application $app;
    private ExtensionManager $manager;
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

        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $this->manager = $manager;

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

    protected function tearDown(): void
    {
        foreach (['confession', 'pagebuilder', 'menu'] as $ext) {
            try {
                $this->manager->detach($ext);
                $this->manager->uninstall($ext);
            } catch (\Throwable) {
            }
        }
    }

    public function test_extensions_dynamically_attach_and_detach_admin_sidebar_items_and_routes_under_admin_dir(): void
    {
        foreach (['menu', 'pagebuilder', 'confession'] as $ext) {
            $this->manager->install($ext);
            $this->manager->attach($ext);
        }

        $seeder = $this->app->container()->get(ConfessionDatabaseSeeder::class);
        self::assertInstanceOf(ConfessionDatabaseSeeder::class, $seeder);
        $seeder->run();

        $admin = $this->createUserWithPermissions('ext_admin@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
            MenuPermission::VIEW->value,
            MenuPermission::MANAGE->value,
            PagebuilderPermission::VIEW->value,
            PagebuilderPermission::EDIT->value,
            ConfessionPermission::VIEW->value,
            ConfessionPermission::MODERATE->value,
        ]);
        $this->loginAs($admin);

        $menuEn = $this->get('/en/admin/menus');
        self::assertSame(HttpStatus::OK->value, $menuEn->getStatusCode());
        $menuHtml = (string) $menuEn->getBody();
        self::assertStringContainsString('data-module="AdminSidebar"', $menuHtml);
        self::assertStringContainsString('data-admin-active-page="ext.menu.admin.index"', $menuHtml);
        self::assertStringContainsString('data-admin-page="ext.menu.admin.index"', $menuHtml);
        self::assertStringContainsString('data-admin-page="ext.pagebuilder.admin.index"', $menuHtml);
        self::assertStringContainsString('data-admin-page="confession.admin.index"', $menuHtml);

        $pbTr = $this->get('/tr/yonetim/sayfa-olusturucu');
        self::assertSame(HttpStatus::OK->value, $pbTr->getStatusCode());
        $pbHtml = (string) $pbTr->getBody();
        self::assertStringContainsString('data-admin-active-page="ext.pagebuilder.admin.index"', $pbHtml);
        self::assertStringContainsString('href="/tr/yonetim/menuler"', $pbHtml);
        self::assertStringContainsString('href="/tr/yonetim/itiraflar"', $pbHtml);

        $confTr = $this->get('/tr/yonetim/itiraflar');
        self::assertSame(HttpStatus::OK->value, $confTr->getStatusCode());
        $confHtml = (string) $confTr->getBody();
        self::assertStringContainsString('data-admin-active-page="confession.admin.index"', $confHtml);

        $this->manager->detach('confession');
        $nav = $this->app->container()->get(AdminNavigationRegistryInterface::class);
        self::assertInstanceOf(AdminNavigationRegistryInterface::class, $nav);

        $afterConfDetach = (string) $this->get('/en/admin/dashboard')->getBody();
        self::assertStringNotContainsString('data-admin-page="confession.admin.index"', $afterConfDetach);
        self::assertStringContainsString('data-admin-page="ext.menu.admin.index"', $afterConfDetach);
        self::assertStringContainsString('data-admin-page="ext.pagebuilder.admin.index"', $afterConfDetach);

        $this->manager->detach('pagebuilder');
        $this->manager->detach('menu');

        $afterAllDetach = (string) $this->get('/en/admin/dashboard')->getBody();
        self::assertStringNotContainsString('data-admin-page="ext.pagebuilder.admin.index"', $afterAllDetach);
        self::assertStringNotContainsString('data-admin-page="ext.menu.admin.index"', $afterAllDetach);
    }

    private function get(string $path): ResponseInterface
    {
        $request = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(['sid' => $this->session->id()]);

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
            UserColumn::NAME->value => 'Ext Admin',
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
        $cache = $this->app->container()->get(CacheStoreInterface::class);
        if ($cache instanceof CacheStoreInterface) {
            $cache->setContext('localhost', Locale::EN);
        }
        $this->session->start();
        $this->session->set(SessionKey::USER_ID, $user->id());
        $this->session->set(SessionKey::LAST_ACTIVE_AT, time());
        $this->session->set(SessionKey::CREATED_AT, time());
        $this->csrf->token();
        if ($cache instanceof CacheStoreInterface) {
            $sid = $this->session->id();
            $enSession = $cache->getScoped(CacheKey::SESSION, $sid);
            $cache->setContext('localhost', Locale::TR);
            if (is_array($enSession)) {
                $cache->setScoped(CacheKey::SESSION, $sid, $enSession);
            }
            $cache->setContext('localhost', Locale::EN);
        }
    }
}
