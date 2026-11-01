<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Config\FileConfig;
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
use App\Extensions\ThemeManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use Extensions\Menu\Enums\MenuPermission;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class AdminMultiThemeFeatureTest extends TestCase
{
    private Application $app;
    private ExtensionManager $manager;
    private ThemeManager $themes;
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
        $this->manager->install('menu');
        $this->manager->attach('menu');

        $themes = $this->app->container()->get(ThemeManager::class);
        self::assertInstanceOf(ThemeManager::class, $themes);
        $this->themes = $themes;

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
        $this->themes->activateAdmin('admin-default');
        try {
            $this->manager->detach('menu');
            $this->manager->uninstall('menu');
        } catch (\Throwable) {
        }
    }

    public function test_pluggable_admin_theme_switches_dynamically_and_inherits_tokens_sidebar_and_extension_pages(): void
    {
        $admin = $this->createUserWithPermissions('theme_admin@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
            PermissionKey::THEME_MANAGE->value,
            MenuPermission::VIEW->value,
        ]);
        $this->loginAs($admin);

        $themesPage = (string) $this->get('/en/admin/themes')->getBody();
        self::assertStringContainsString('admin-default', $themesPage);
        self::assertStringContainsString('admin-ocean', $themesPage);

        $activateOcean = $this->post('/en/admin/themes/activate', [
            'theme' => 'admin-ocean',
            'context' => 'admin',
        ]);
        self::assertSame(HttpStatus::OK->value, $activateOcean->getStatusCode());
        self::assertSame('admin-ocean', $this->themes->activeAdminTheme());
        self::assertSame('default', $this->themes->activeTheme());

        $enDashHtml = (string) $this->get('/en/admin/dashboard')->getBody();
        self::assertStringContainsString('data-admin-theme-variant="ocean"', $enDashHtml);
        self::assertStringContainsString('Ocean Edition', $enDashHtml);
        self::assertStringContainsString('admin-ocean.css', $enDashHtml);
        self::assertStringContainsString('admin-shell.css', $enDashHtml);
        self::assertStringContainsString('tokens.css', $enDashHtml);
        self::assertStringContainsString('data-module="AdminSidebar"', $enDashHtml);
        self::assertStringContainsString('data-admin-active-page="admin.dashboard"', $enDashHtml);

        $trMenuHtml = (string) $this->get('/tr/yonetim/menuler')->getBody();
        self::assertStringContainsString('data-admin-theme-variant="ocean"', $trMenuHtml);
        self::assertStringContainsString('Okyanus Surumu', $trMenuHtml);
        self::assertStringContainsString('data-admin-active-page="ext.menu.admin.index"', $trMenuHtml);

        $revertDefault = $this->post('/en/admin/themes/activate', [
            'theme' => 'admin-default',
            'context' => 'admin',
        ]);
        self::assertSame(HttpStatus::OK->value, $revertDefault->getStatusCode());
        $revertedHtml = (string) $this->get('/en/admin/dashboard')->getBody();
        self::assertStringNotContainsString('data-admin-theme-variant="ocean"', $revertedHtml);
        self::assertStringNotContainsString('admin-ocean.css', $revertedHtml);

        $adminShellCss = (string) file_get_contents(FileConfig::resolve(FileConfig::THEMES . '/admin-default/assets/dist/css/admin-shell.css'));
        self::assertStringContainsString('font-family: "Outfit"', $adminShellCss);
        self::assertStringContainsString('--font-family-admin: "Outfit"', $adminShellCss);
        self::assertFileExists(FileConfig::resolve(FileConfig::PUBLIC_ASSETS_DIST . '/webfonts/outfit-latin.woff2'));
        self::assertFileExists(FileConfig::resolve(FileConfig::PUBLIC_ASSETS_DIST . '/webfonts/outfit-latin-ext.woff2'));
        self::assertFileExists(FileConfig::resolve(FileConfig::PUBLIC_ASSETS_DIST . '/webfonts/caveat-latin.woff2'));
        self::assertFileExists(FileConfig::resolve(FileConfig::PUBLIC_ASSETS_DIST . '/webfonts/caveat-latin-ext.woff2'));
        self::assertStringContainsString('data-admin-theme-variant="ocean"', (string) file_get_contents(FileConfig::resolve(FileConfig::PUBLIC_ASSETS_DIST . '/' . FileConfig::BUNDLE_ADMIN_CSS)));
        self::assertStringContainsString('const defaultInit_ = initAnnouncementBar; function initAnnouncementBar(', (string) file_get_contents(FileConfig::resolve(FileConfig::PUBLIC_ASSETS_DIST . '/' . FileConfig::BUNDLE_ADMIN_JS)));
    }

    public function test_admin_default_theme_settings_persist_and_user_cookies_override_on_ssr(): void
    {
        $admin = $this->createUserWithPermissions('theme_settings_admin@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
            PermissionKey::THEME_MANAGE->value,
        ]);
        $this->loginAs($admin);

        $themesHtml = (string) $this->get('/en/admin/themes')->getBody();
        self::assertStringContainsString('data-admin-theme-settings-form', $themesHtml);
        self::assertStringContainsString('data-tab-target="font"', $themesHtml);
        self::assertStringContainsString('data-tab-target="layout"', $themesHtml);
        self::assertStringContainsString('data-set-font="handwriting"', $themesHtml);
        self::assertStringContainsString('data-set-nav="sidebar"', $themesHtml);
        self::assertStringContainsString('data-set-columns="triple"', $themesHtml);
        self::assertStringContainsString('data-theme-reset', $themesHtml);

        $saveResponse = $this->post('/en/admin/themes/settings', [
            'mode' => 'ocean',
            'accent' => 'emerald',
            'font' => 'handwriting',
            'nav' => 'sidebar',
            'columns' => 'triple',
        ]);
        self::assertSame(HttpStatus::OK->value, $saveResponse->getStatusCode());

        $defaultSsrHtml = (string) $this->get('/en')->getBody();
        self::assertStringContainsString('data-theme="ocean"', $defaultSsrHtml);
        self::assertStringContainsString('data-theme-accent="emerald"', $defaultSsrHtml);
        self::assertStringContainsString('data-theme-font="handwriting"', $defaultSsrHtml);
        self::assertStringContainsString('data-theme-nav="sidebar"', $defaultSsrHtml);
        self::assertStringContainsString('data-theme-columns="triple"', $defaultSsrHtml);
        self::assertStringContainsString('data-default-theme="ocean"', $defaultSsrHtml);
        self::assertStringContainsString('data-default-font="handwriting"', $defaultSsrHtml);
        self::assertStringContainsString('data-default-nav="sidebar"', $defaultSsrHtml);
        self::assertStringContainsString('data-default-columns="triple"', $defaultSsrHtml);

        $cookieOverrideHtml = (string) $this->get('/tr', [
            'theme_mode' => 'midnight',
            'theme_accent' => 'amber',
            'theme_font' => 'dynamic',
            'theme_nav' => 'header',
            'theme_columns' => 'single',
        ])->getBody();
        self::assertStringContainsString('data-theme="midnight"', $cookieOverrideHtml);
        self::assertStringContainsString('data-theme-accent="amber"', $cookieOverrideHtml);
        self::assertStringContainsString('data-theme-font="dynamic"', $cookieOverrideHtml);
        self::assertStringContainsString('data-theme-nav="header"', $cookieOverrideHtml);
        self::assertStringContainsString('data-theme-columns="single"', $cookieOverrideHtml);
        self::assertStringContainsString('data-default-theme="ocean"', $cookieOverrideHtml);

        $invalidCookieHtml = (string) $this->get('/en', [
            'theme_mode' => 'invalid_mode',
            'theme_font' => 'comic_sans',
        ])->getBody();
        self::assertStringContainsString('data-theme="ocean"', $invalidCookieHtml);
        self::assertStringContainsString('data-theme-font="handwriting"', $invalidCookieHtml);
    }

    private function get(string $path, array $cookies = []): ResponseInterface
    {
        $request = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(array_merge(['sid' => $this->session->id()], $cookies));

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
            UserColumn::NAME->value => 'Theme Admin',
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
