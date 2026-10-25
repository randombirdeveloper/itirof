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
        $verifyToken = is_string($regData['verification_token'] ?? null) ? $regData['verification_token'] : '';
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
        $resetToken = is_string($resetData['reset_token'] ?? null) ? $resetData['reset_token'] : '';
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
