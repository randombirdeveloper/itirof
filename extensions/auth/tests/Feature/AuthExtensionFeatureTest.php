<?php

declare(strict_types=1);

namespace Extensions\Auth\Tests\Feature;

use App\Config\FileConfig;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\ExtensionStatus;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\UserStatus;
use App\Extensions\ExtensionManager;
use App\Extensions\ExtensionRuntime;
use App\Extensions\ThemeManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Http\Routing\RouteDefinition;
use App\Kernel\Application;
use Extensions\Auth\AuthExtensionProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class AuthExtensionFeatureTest extends TestCase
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

        $config = $this->app->container()->get(\App\Contracts\ConfigInterface::class);
        if ($config instanceof \App\Config\ConfigRepository) {
            $config->set(\App\Enums\ConfigKey::SECURITY_AUTH_RATE_LIMIT, 20);
        }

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

        $themes = $this->app->container()->get(ThemeManager::class);
        self::assertInstanceOf(ThemeManager::class, $themes);
        $themes->activate('default');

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
        try {
            $this->manager->detach('auth');
            $this->manager->uninstall('auth');
        } catch (\Throwable) {
        }
    }

    public function test_auth_plugin_is_inactive_by_default_and_activates_cleanly_on_attach(): void
    {
        $runtime = $this->app->container()->get(ExtensionRuntime::class);
        self::assertInstanceOf(ExtensionRuntime::class, $runtime);
        self::assertNull($runtime->status('auth'));
        self::assertSame(HttpStatus::NOT_FOUND->value, $this->get('/en/auth/login')->getStatusCode());

        $installed = $this->manager->install('auth');
        self::assertSame(ExtensionStatus::INSTALLED, $installed->status());
        $attached = $this->manager->attach('auth');
        self::assertSame(ExtensionStatus::ATTACHED, $attached->status());

        $registry = $this->app->container()->get(ThemeComponentRegistryInterface::class);
        self::assertInstanceOf(ThemeComponentRegistryInterface::class, $registry);
        self::assertNotNull($registry->find(AuthExtensionProvider::COMPONENT_NAME));

        $enLogin = $this->get('/en/auth/login');
        self::assertSame(HttpStatus::OK->value, $enLogin->getStatusCode());
        self::assertStringContainsString('Sign In to Your Account', (string) $enLogin->getBody());

        $enRegister = $this->get('/en/auth/register');
        self::assertSame(HttpStatus::OK->value, $enRegister->getStatusCode());
        self::assertStringContainsString('Create a New Account', (string) $enRegister->getBody());

        $enForgot = $this->get('/en/auth/forgot-password');
        self::assertSame(HttpStatus::OK->value, $enForgot->getStatusCode());
        self::assertStringContainsString('Reset Your Password', (string) $enForgot->getBody());

        $trLogin = $this->get('/tr/giris');
        self::assertSame(HttpStatus::OK->value, $trLogin->getStatusCode());
        self::assertStringContainsString('Hesabınıza Giriş Yapın', (string) $trLogin->getBody());

        $detached = $this->manager->detach('auth');
        self::assertSame(ExtensionStatus::DETACHED, $detached->status());
        self::assertNull($registry->find(AuthExtensionProvider::COMPONENT_NAME));

        $router = $this->app->container()->get(RouterInterface::class);
        self::assertInstanceOf(RouterInterface::class, $router);
        foreach ($router->routes() as $route) {
            if ($route instanceof RouteDefinition) {
                self::assertNotSame(AuthExtensionProvider::EXTENSION_NAMESPACE, $route->extensionNamespace);
            }
        }
    }

    public function test_auth_plugin_handles_registration_verification_login_password_reset_and_logout(): void
    {
        $this->manager->install('auth');
        $this->manager->attach('auth');
        $this->session->start();

        $regResp = $this->post('/en/auth/register/submit', [
            'name' => 'Plugin User',
            'email' => 'plugin.user@example.com',
            'password' => 'StrongPass123!@#',
            'locale' => 'en',
        ]);
        self::assertSame(HttpStatus::CREATED->value, $regResp->getStatusCode());
        $regJson = json_decode((string) $regResp->getBody(), true);
        self::assertIsArray($regJson);
        $regData = is_array($regJson['data'] ?? null) ? $regJson['data'] : [];
        self::assertArrayNotHasKey('verification_token', $regData);

        $users = $this->app->container()->get(\App\Contracts\UserRepositoryInterface::class);
        self::assertInstanceOf(\App\Contracts\UserRepositoryInterface::class, $users);
        $createdUser = $users->findByEmail('plugin.user@example.com');
        self::assertNotNull($createdUser);
        $emailVerifier = $this->app->container()->get(\App\Services\EmailVerificationService::class);
        self::assertInstanceOf(\App\Services\EmailVerificationService::class, $emailVerifier);
        $verifyToken = $emailVerifier->generateToken($createdUser);
        self::assertNotSame('', $verifyToken);

        $inactiveLogin = $this->post('/en/auth/login/submit', [
            'email' => 'plugin.user@example.com',
            'password' => 'StrongPass123!@#',
        ]);
        self::assertSame(HttpStatus::UNAUTHORIZED->value, $inactiveLogin->getStatusCode());

        $verifyResp = $this->post('/en/auth/verify-email', ['token' => $verifyToken]);
        self::assertSame(HttpStatus::OK->value, $verifyResp->getStatusCode());
        $verifyJson = json_decode((string) $verifyResp->getBody(), true);
        self::assertIsArray($verifyJson);
        $verifyData = is_array($verifyJson['data'] ?? null) ? $verifyJson['data'] : [];
        self::assertSame(UserStatus::ACTIVE->value, $verifyData['status'] ?? null);

        $loginResp = $this->post('/en/auth/login/submit', [
            'email' => 'plugin.user@example.com',
            'password' => 'StrongPass123!@#',
        ]);
        self::assertSame(HttpStatus::OK->value, $loginResp->getStatusCode());

        $resetLinkResp = $this->post('/en/auth/password-reset/request', [
            'email' => 'plugin.user@example.com',
        ]);
        self::assertSame(HttpStatus::OK->value, $resetLinkResp->getStatusCode());
        $resetJson = json_decode((string) $resetLinkResp->getBody(), true);
        self::assertIsArray($resetJson);
        $resetData = is_array($resetJson['data'] ?? null) ? $resetJson['data'] : [];
        self::assertArrayNotHasKey('reset_token', $resetData);
        self::assertTrue($resetData['accepted'] ?? false);

        $resetService = $this->app->container()->get(\App\Services\PasswordResetService::class);
        self::assertInstanceOf(\App\Services\PasswordResetService::class, $resetService);
        $resetToken = (string) $resetService->issueToken('plugin.user@example.com');
        self::assertSame(64, strlen($resetToken));

        $resetConfirmResp = $this->post('/en/auth/password-reset/confirm', [
            'token' => $resetToken,
            'password' => 'UpdatedStrongPass456!@#',
        ]);
        self::assertSame(HttpStatus::OK->value, $resetConfirmResp->getStatusCode());

        $this->session->start();
        $reloginResp = $this->post('/en/auth/login/submit', [
            'email' => 'plugin.user@example.com',
            'password' => 'UpdatedStrongPass456!@#',
        ]);
        self::assertSame(HttpStatus::OK->value, $reloginResp->getStatusCode());

        $logoutResp = $this->post('/en/auth/logout', []);
        self::assertSame(HttpStatus::OK->value, $logoutResp->getStatusCode());
    }

    public function test_member_registration_and_login_can_be_closed_while_admin_login_stays_open(): void
    {
        $this->manager->install('auth');
        $this->manager->attach('auth');
        $this->session->start();

        $portal = $this->app->container()->get(\Extensions\Auth\Services\AuthPortalService::class);
        self::assertInstanceOf(\Extensions\Auth\Services\AuthPortalService::class, $portal);
        $portal->updateSettings(new \Extensions\Auth\DTO\Request\UpdateAuthSettingsRequest(allow_registration: 0, allow_login: 1));
        self::assertFalse($portal->isRegistrationAllowed());
        self::assertTrue($portal->isLoginAllowed());

        $regPage = $this->get('/en/auth/register');
        self::assertSame(HttpStatus::OK->value, $regPage->getStatusCode());
        self::assertStringContainsString('data-auth-closed="register"', (string) $regPage->getBody());

        $blockedReg = $this->post('/en/auth/register/submit', ['name' => 'Blocked', 'email' => 'blocked@example.com', 'password' => 'StrongPass123!@#', 'locale' => 'en']);
        self::assertSame(HttpStatus::FORBIDDEN->value, $blockedReg->getStatusCode());

        $portal->updateSettings(new \Extensions\Auth\DTO\Request\UpdateAuthSettingsRequest(allow_registration: 0, allow_login: 0, allow_password_reset: 0));
        self::assertFalse($portal->isLoginAllowed());
        self::assertFalse($portal->isPasswordResetAllowed());

        $loginPage = $this->get('/en/auth/login');
        self::assertSame(HttpStatus::OK->value, $loginPage->getStatusCode());
        self::assertStringContainsString('data-auth-closed="login"', (string) $loginPage->getBody());

        $forgotPage = $this->get('/en/auth/forgot-password');
        self::assertSame(HttpStatus::OK->value, $forgotPage->getStatusCode());
        self::assertStringContainsString('data-auth-closed="reset"', (string) $forgotPage->getBody());
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->post('/en/auth/password-reset/request', ['email' => 'blocked@example.com'])->getStatusCode());

        $auth = $this->app->container()->get(\App\Contracts\AuthServiceInterface::class);
        $users = $this->app->container()->get(\App\Contracts\UserRepositoryInterface::class);
        $roles = $this->app->container()->get(\App\Contracts\RoleRepositoryInterface::class);
        $perms = $this->app->container()->get(\App\Contracts\PermissionRepositoryInterface::class);
        self::assertInstanceOf(\App\Contracts\AuthServiceInterface::class, $auth);
        self::assertInstanceOf(\App\Contracts\UserRepositoryInterface::class, $users);
        self::assertInstanceOf(\App\Contracts\RoleRepositoryInterface::class, $roles);
        self::assertInstanceOf(\App\Contracts\PermissionRepositoryInterface::class, $perms);

        $adminUser = $users->save(new \App\Entities\User([
            \App\Enums\UserColumn::NAME->value => 'Root Admin',
            \App\Enums\UserColumn::EMAIL->value => 'admin.open@example.com',
            \App\Enums\UserColumn::PASSWORD_HASH->value => $auth->hashPassword('StrongPass123!@#'),
            \App\Enums\UserColumn::STATUS->value => UserStatus::ACTIVE,
            \App\Enums\UserColumn::LOCALE->value => \App\Enums\Locale::EN,
        ]));
        $role = $roles->save(new \App\Entities\Role([\App\Enums\RoleColumn::SLUG->value => 'super_admin_test', \App\Enums\RoleColumn::NAME_KEY->value => 'Super Admin']));
        foreach ([\App\Enums\PermissionKey::ADMIN_ACCESS->value, \Extensions\Auth\Enums\AuthPermission::MANAGE->value] as $pKey) {
            $perm = $perms->findByKey($pKey) ?? $perms->save(new \App\Entities\Permission([\App\Enums\PermissionColumn::KEY_NAME->value => $pKey]));
            $roles->grantPermission((int) $role->id(), (int) $perm->id());
        }
        $users->assignRole((int) $adminUser->id(), (int) $role->id());

        $blockedMemberLogin = $this->post('/en/auth/login/submit', ['email' => 'admin.open@example.com', 'password' => 'StrongPass123!@#']);
        self::assertSame(HttpStatus::FORBIDDEN->value, $blockedMemberLogin->getStatusCode());

        $adminLogin = $this->post('/en/admin/sign-in/submit', ['email' => 'admin.open@example.com', 'password' => 'StrongPass123!@#']);
        self::assertSame(HttpStatus::OK->value, $adminLogin->getStatusCode());
        self::assertSame(HttpStatus::OK->value, $this->get('/en/admin/auth-portal')->getStatusCode());
        self::assertSame(HttpStatus::OK->value, $this->post('/en/admin/auth-portal/settings', ['allow_registration' => 1, 'allow_login' => 1, 'allow_password_reset' => 1])->getStatusCode());
    }

    private function get(string $path): ResponseInterface
    {
        $req = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(['sid' => $this->session->id()]);

        return $this->kernel->handle($req);
    }

    private function post(string $path, array $body): ResponseInterface
    {
        $req = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody($body);

        return $this->kernel->handle($req);
    }
}
