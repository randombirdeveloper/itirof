<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
use App\Contracts\ConfigInterface;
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
use App\Enums\ConfigKey;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class AdminAuthAndErrorPagesFeatureTest extends TestCase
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

    public function test_standalone_admin_login_and_error_pages_render_without_site_header_footer_or_admin_sidebar(): void
    {
        $enLogin = $this->getHtml('/en/admin/sign-in');
        self::assertSame(HttpStatus::OK->value, $enLogin->getStatusCode());
        $enLoginHtml = (string) $enLogin->getBody();
        self::assertStringContainsString('data-admin-auth-card="login"', $enLoginHtml);
        self::assertStringContainsString('data-dialog-open="themeWidget"', $enLoginHtml);
        self::assertStringContainsString('data-module="ThemeToggle"', $enLoginHtml);
        self::assertStringNotContainsString('<header class="site-header">', $enLoginHtml);
        self::assertStringNotContainsString('<footer class="site-footer">', $enLoginHtml);
        self::assertStringNotContainsString('<header class="admin-topbar"', $enLoginHtml);
        self::assertStringNotContainsString('id="admin-sidebar"', $enLoginHtml);

        $trLogin = $this->getHtml('/tr/yonetim/oturum-ac');
        self::assertSame(HttpStatus::OK->value, $trLogin->getStatusCode());
        $trLoginHtml = (string) $trLogin->getBody();
        self::assertStringContainsString('data-admin-auth-card="login"', $trLoginHtml);
        self::assertStringNotContainsString('<header class="site-header">', $trLoginHtml);
        self::assertStringNotContainsString('<footer class="site-footer">', $trLoginHtml);

        $notFound = $this->getHtml('/tr/olmayan-sayfa');
        self::assertSame(HttpStatus::NOT_FOUND->value, $notFound->getStatusCode());
        $notFoundHtml = (string) $notFound->getBody();
        self::assertStringContainsString('data-error-status="404"', $notFoundHtml);
        self::assertStringContainsString('class="error-card"', $notFoundHtml);
        self::assertStringContainsString('data-dialog-open="themeWidget"', $notFoundHtml);
        self::assertStringContainsString('data-module="ThemeToggle"', $notFoundHtml);
        self::assertStringNotContainsString('<header class="site-header">', $notFoundHtml);
        self::assertStringNotContainsString('<footer class="site-footer">', $notFoundHtml);
        self::assertStringNotContainsString('<nav class="mobile-bottom-bar"', $notFoundHtml);

        $bareTrRedirect = $this->getHtml('/yonetim');
        self::assertSame(HttpStatus::FOUND->value, $bareTrRedirect->getStatusCode());
        self::assertSame('/tr/yonetim/oturum-ac', $bareTrRedirect->getHeaderLine('Location'));

        $bareEnRedirect = $this->getHtml('/admin');
        self::assertSame(HttpStatus::FOUND->value, $bareEnRedirect->getStatusCode());
        self::assertSame('/en/admin/sign-in', $bareEnRedirect->getHeaderLine('Location'));

        $router = $this->app->container()->get(\App\Contracts\RouterInterface::class);
        self::assertInstanceOf(\App\Contracts\RouterInterface::class, $router);
        $loginRouteDef = $router->routes()[\App\Enums\RouteName::ADMIN_LOGIN->value] ?? null;
        self::assertInstanceOf(\App\Http\Routing\RouteDefinition::class, $loginRouteDef);
        $router->add(new \App\Http\Routing\RouteDefinition(
            name: \App\Enums\RouteName::ADMIN_LOGIN,
            method: HttpMethod::GET,
            slugKey: \App\Enums\LangKey::ROUTE_ADMIN_LOGIN,
            controller: $loginRouteDef->controller,
            action: $loginRouteDef->action,
            group: $loginRouteDef->group,
            localized: true,
            isAdmin: true,
            extensionNamespace: 'temp.unregistered',
            pageName: $loginRouteDef->pageName,
        ));
        $Ref = new \ReflectionProperty($router, 'routes');
        $currentRoutes = $Ref->getValue($router);
        self::assertIsArray($currentRoutes);
        unset($currentRoutes[\App\Enums\RouteName::ADMIN_LOGIN->value]);
        $Ref->setValue($router, $currentRoutes);
        $compRef = new \ReflectionProperty($router, 'compiled');
        $compRef->setValue($router, null);

        $fallback401 = $this->getHtml('/yonetim');
        self::assertSame(HttpStatus::UNAUTHORIZED->value, $fallback401->getStatusCode());
        self::assertStringContainsString('data-error-status="401"', (string) $fallback401->getBody());
        self::assertStringContainsString('Bu Sayfayı Görüntülemek İçin Giriş Yapmalısınız', (string) $fallback401->getBody());

        $router->add($loginRouteDef);

        $unauthAdmin = $this->getHtml('/tr/yonetim/panel');
        self::assertSame(HttpStatus::UNAUTHORIZED->value, $unauthAdmin->getStatusCode());
        $unauthHtml = (string) $unauthAdmin->getBody();
        self::assertStringContainsString('data-error-status="401"', $unauthHtml);
        self::assertStringContainsString('/tr/yonetim/oturum-ac', $unauthHtml);
        self::assertStringNotContainsString('<header class="site-header">', $unauthHtml);
        self::assertStringNotContainsString('<footer class="site-footer">', $unauthHtml);
    }

    public function test_admin_login_requires_admin_access_and_works_when_public_member_login_is_disabled(): void
    {
        $this->session->start();
        $seeder = $this->app->container()->get(\App\Database\SeederRunner::class);
        self::assertInstanceOf(\App\Database\SeederRunner::class, $seeder);
        $seeder->run();

        $seededLogin = $this->postHtml('/tr/yonetim/oturum-ac/onay', [
            'email' => 'admin',
            'password' => 'admin',
        ]);
        self::assertSame(HttpStatus::FOUND->value, $seededLogin->getStatusCode());
        self::assertSame('/tr/yonetim/panel', $seededLogin->getHeaderLine('Location'));

        $loggedBareTr = $this->getHtml('/yonetim');
        self::assertSame(HttpStatus::FOUND->value, $loggedBareTr->getStatusCode());
        self::assertSame('/tr/yonetim/panel', $loggedBareTr->getHeaderLine('Location'));

        $this->postHtml('/tr/yonetim/oturum-kapat', []);

        $config = $this->app->container()->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $config->set(ConfigKey::AUTH_ALLOW_REGISTRATION, false);
        $config->set(ConfigKey::AUTH_ALLOW_LOGIN, false);

        $normalMember = $this->createUserWithPermissions('member@example.com', []);
        $adminUser = $this->createUserWithPermissions('admin@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
        ]);

        $blockedPublicReg = $this->post('/en/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'StrongPass123!@#',
            'locale' => 'en',
        ]);
        self::assertSame(HttpStatus::FORBIDDEN->value, $blockedPublicReg->getStatusCode());

        $blockedPublicLogin = $this->post('/en/login', [
            'email' => $normalMember->email(),
            'password' => 'Password123!',
        ]);
        self::assertSame(HttpStatus::FORBIDDEN->value, $blockedPublicLogin->getStatusCode());

        $nonAdminAttempt = $this->post('/en/admin/sign-in/submit', [
            'email' => $normalMember->email(),
            'password' => 'Password123!',
        ]);
        self::assertSame(HttpStatus::FORBIDDEN->value, $nonAdminAttempt->getStatusCode());

        $adminHtmlLogin = $this->postHtml('/tr/yonetim/oturum-ac/onay', [
            'email' => $adminUser->email(),
            'password' => 'Password123!',
        ]);
        self::assertSame(HttpStatus::FOUND->value, $adminHtmlLogin->getStatusCode());
        self::assertSame('/tr/yonetim/panel', $adminHtmlLogin->getHeaderLine('Location'));

        $alreadyLoggedIn = $this->getHtml('/tr/yonetim/oturum-ac');
        self::assertSame(HttpStatus::FOUND->value, $alreadyLoggedIn->getStatusCode());
        self::assertSame('/tr/yonetim/panel', $alreadyLoggedIn->getHeaderLine('Location'));

        $logoutResp = $this->postHtml('/tr/yonetim/oturum-kapat', []);
        self::assertSame(HttpStatus::FOUND->value, $logoutResp->getStatusCode());
        self::assertSame('/tr/yonetim/oturum-ac', $logoutResp->getHeaderLine('Location'));
    }

    private function getHtml(string $path): ResponseInterface
    {
        $request = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $path), ['Accept' => 'text/html']))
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

    private function postHtml(string $path, array $body): ResponseInterface
    {
        $request = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost' . $path), ['Accept' => 'text/html']))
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
            UserColumn::NAME->value => 'Tester',
            UserColumn::EMAIL->value => $email,
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::EN,
        ]));

        $role = $roles->save(new Role([
            RoleColumn::SLUG->value => 'role_' . md5($email),
            RoleColumn::NAME_KEY->value => 'Role',
        ]));

        foreach ($permissionKeys as $permKey) {
            if (!is_string($permKey)) {
                continue;
            }
            $perm = $perms->findByKey($permKey) ?? $perms->save(new Permission([
                PermissionColumn::KEY_NAME->value => $permKey,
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
}
