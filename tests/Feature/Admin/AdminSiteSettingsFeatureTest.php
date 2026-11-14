<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Config\FileConfig;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SessionInterface;
use App\Contracts\SiteSettingServiceInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\SessionKey;
use App\Enums\ThemeAccentPalette;
use App\Enums\ThemeColumnLayout;
use App\Enums\ThemeFontStyle;
use App\Enums\ThemeNavigationStyle;
use App\Enums\ThemeSurfaceMode;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class AdminSiteSettingsFeatureTest extends TestCase
{
    private Application $app;
    private HttpKernelInterface $kernel;
    private SessionInterface $session;
    private CsrfGuardInterface $csrf;
    private int $adminUserId = 0;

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
        $this->session->start();

        $csrf = $this->app->container()->get(CsrfGuardInterface::class);
        self::assertInstanceOf(CsrfGuardInterface::class, $csrf);
        $this->csrf = $csrf;

        $this->seedAdminUser();
    }

    public function test_admin_settings_page_renders_with_tabs_and_form_controls(): void
    {
        $response = $this->dispatch('GET', '/en/admin/settings');
        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());

        $body = (string) $response->getBody();
        self::assertStringContainsString('data-admin-view-root="settings"', $body);
        self::assertStringContainsString('data-admin-view-tab="identity"', $body);
        self::assertStringContainsString('data-admin-view-tab="appearance"', $body);
        self::assertStringContainsString('data-admin-view-tab="multilingual"', $body);
        self::assertStringContainsString('data-admin-view-tab="demo"', $body);

        self::assertStringContainsString('name="site_name"', $body);
        self::assertStringContainsString('name="logo_text"', $body);
        self::assertStringContainsString('name="slogan"', $body);
        self::assertStringContainsString('name="site_url"', $body);
        self::assertStringContainsString('name="site_url_confirm"', $body);
        self::assertStringContainsString('name="mode"', $body);
        self::assertStringContainsString('name="accent"', $body);
        self::assertStringContainsString('name="multilingual_enabled"', $body);
        self::assertStringContainsString('name="multilingual_content"', $body);
        self::assertStringContainsString('name="demo_mode"', $body);

        self::assertStringContainsString('admin-hint-card', $body);
        self::assertStringContainsString('admin-hint-card-icon', $body);
        self::assertStringContainsString('admin-hint-card-text', $body);
    }

    public function test_admin_can_update_site_settings_and_enable_demo_mode(): void
    {
        $payload = [
            'site_name' => 'CampusVibe',
            'logo_text' => 'CampusVibe Hub',
            'slogan' => 'Official Campus Network',
            'site_url' => 'https://campusvibe.edu',
            'multilingual_enabled' => '1',
            'multilingual_content' => '1',
            'default_locale' => Locale::TR->value,
            'demo_mode' => '1',
            'mode' => ThemeSurfaceMode::DARK->value,
            'accent' => ThemeAccentPalette::EMERALD->value,
            'font' => ThemeFontStyle::DYNAMIC->value,
            'nav' => ThemeNavigationStyle::SIDEBAR->value,
            'columns' => ThemeColumnLayout::DOUBLE->value,
        ];

        $postResponse = $this->dispatch('POST', '/en/admin/settings/update', $payload);
        self::assertSame(HttpStatus::FOUND->value, $postResponse->getStatusCode());

        $service = $this->app->container()->get(SiteSettingServiceInterface::class);
        self::assertInstanceOf(SiteSettingServiceInterface::class, $service);
        self::assertSame('CampusVibe', $service->get('site_name'));
        self::assertSame('CampusVibe Hub', $service->get('logo_text'));
        self::assertSame('https://campusvibe.edu', $service->get('site_url'));
        self::assertTrue($service->isDemoMode());

        $refreshed = $this->dispatch('GET', '/en/admin/settings');
        self::assertSame(HttpStatus::OK->value, $refreshed->getStatusCode());
        $body = (string) $refreshed->getBody();

        self::assertStringContainsString('CampusVibe', $body);
        self::assertStringContainsString('CampusVibe Hub', $body);
        self::assertStringContainsString('DEMO MODE', $body);
    }

    public function test_topbar_user_dropdown_and_settings_navigation(): void
    {
        $response = $this->dispatch('GET', '/en/admin/dashboard');
        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());

        $body = (string) $response->getBody();
        self::assertStringContainsString('data-admin-dropdown', $body);
        self::assertStringContainsString('data-admin-dropdown-toggle', $body);
        self::assertStringContainsString('data-admin-dropdown-menu', $body);
        self::assertStringContainsString('/en/admin/settings', $body);
    }

    public function test_sidebar_groups_render_accordion_toggles_and_active_state(): void
    {
        $response = $this->dispatch('GET', '/en/admin/settings');
        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());

        $body = (string) $response->getBody();
        self::assertStringContainsString('data-sidebar-group-toggle', $body);
        self::assertStringContainsString('data-sidebar-group-list', $body);
        self::assertStringContainsString('data-admin-nav-group="system"', $body);
        self::assertStringContainsString('admin-sidebar-group-caret', $body);
    }

    private function dispatch(string $method, string $path, array $postData = []): ResponseInterface
    {
        $this->session->start();
        $this->session->set(SessionKey::USER_ID, $this->adminUserId);
        $this->session->set(SessionKey::LAST_ACTIVE_AT, time());
        $this->session->set(SessionKey::CREATED_AT, time());

        $headers = ['Host' => 'localhost', 'Accept' => 'text/html'];
        $parsedBody = [];

        if ($method === 'POST') {
            $token = $this->csrf->token();
            $postData['_csrf'] = $token;
            $parsedBody = $postData;
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';
            $headers['X-CSRF-Token'] = $token;
        }

        $request = (new ServerRequest(
            method: $method,
            uri: new Uri('http://localhost' . $path),
            headers: $headers,
            serverParams: ['REMOTE_ADDR' => '127.0.0.1'],
            cookieParams: ['sid' => $this->session->id()],
            parsedBody: $parsedBody,
        ));

        return $this->kernel->handle($request);
    }

    private function seedAdminUser(): void
    {
        $userRepo = $this->app->container()->get(UserRepositoryInterface::class);
        $roleRepo = $this->app->container()->get(RoleRepositoryInterface::class);
        $permRepo = $this->app->container()->get(PermissionRepositoryInterface::class);

        self::assertInstanceOf(UserRepositoryInterface::class, $userRepo);
        self::assertInstanceOf(RoleRepositoryInterface::class, $roleRepo);
        self::assertInstanceOf(PermissionRepositoryInterface::class, $permRepo);

        $adminUser = $userRepo->findByEmail('admin@itirof.local');
        if ($adminUser !== null && $adminUser->id() !== null) {
            $this->adminUserId = $adminUser->id();
            return;
        }

        $adminRole = $roleRepo->findBySlug('admin');
        if ($adminRole === null) {
            $adminRole = new Role([
                RoleColumn::SLUG->value => 'admin',
                RoleColumn::NAME_KEY->value => 'enums.role.admin',
            ]);
            $roleRepo->save($adminRole);
        }

        foreach (PermissionKey::cases() as $permKey) {
            $perm = $permRepo->findByKey($permKey->value);
            if ($perm === null) {
                $perm = new Permission([
                    PermissionColumn::KEY_NAME->value => $permKey->value,
                    PermissionColumn::EXTENSION->value => null,
                ]);
                $permRepo->save($perm);
            }
            if ($adminRole->id() !== null && $perm->id() !== null) {
                $roleRepo->grantPermission($adminRole->id(), $perm->id());
            }
        }

        $user = new User([
            UserColumn::NAME->value => 'Super Admin',
            UserColumn::EMAIL->value => 'admin@itirof.local',
            UserColumn::PASSWORD_HASH->value => password_hash('Secret123!', PASSWORD_ARGON2ID),
            UserColumn::STATUS->value => UserStatus::ACTIVE->value,
            UserColumn::LOCALE->value => Locale::EN->value,
        ]);
        $userRepo->save($user);

        if ($user->id() !== null && $adminRole->id() !== null) {
            $userRepo->assignRole($user->id(), $adminRole->id());
            $this->adminUserId = $user->id();
        }
    }
}
