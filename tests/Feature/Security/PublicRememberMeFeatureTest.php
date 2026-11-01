<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Contracts\ConfigInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\RememberTokenRepositoryInterface;
use App\Contracts\SessionInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Database\SeederRunner;
use App\Entities\BaseEntity;
use App\Entities\User;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\UserColumn;
use App\Extensions\ExtensionManager;
use App\Extensions\ThemeManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use App\Security\RememberMeService;
use PHPUnit\Framework\TestCase;

final class PublicRememberMeFeatureTest extends TestCase
{
    private Application $app;
    private HttpKernelInterface $kernel;
    private SessionInterface $session;
    private CsrfGuardInterface $csrf;
    private RememberTokenRepositoryInterface $tokens;
    private UserRepositoryInterface $users;
    private ExtensionManager $manager;

    protected function setUp(): void
    {
        $_ENV['APP_ENV'] = 'testing';
        $_ENV['APP_KEY'] = 'base64:4444444444444444444444444444444444444444444=';

        $this->app = new Application();
        $this->app->boot();

        $config = $this->app->container()->get(ConfigInterface::class);
        if ($config instanceof ConfigRepository) {
            $config->set(\App\Enums\ConfigKey::SECURITY_AUTH_RATE_LIMIT, 100);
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

        $seeder = $this->app->container()->get(SeederRunner::class);
        self::assertInstanceOf(SeederRunner::class, $seeder);
        $seeder->run();

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);
        $this->kernel = $kernel;

        $session = $this->app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $this->session = $session;

        $csrf = $this->app->container()->get(CsrfGuardInterface::class);
        self::assertInstanceOf(CsrfGuardInterface::class, $csrf);
        $this->csrf = $csrf;

        $tokens = $this->app->container()->get(RememberTokenRepositoryInterface::class);
        self::assertInstanceOf(RememberTokenRepositoryInterface::class, $tokens);
        $this->tokens = $tokens;

        $users = $this->app->container()->get(UserRepositoryInterface::class);
        self::assertInstanceOf(UserRepositoryInterface::class, $users);
        $this->users = $users;

        $themes = $this->app->container()->get(ThemeManager::class);
        self::assertInstanceOf(ThemeManager::class, $themes);
        $themes->activate('default');

        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $this->manager = $manager;

        $this->manager->install('auth');
        $this->manager->attach('auth');
    }

    protected function tearDown(): void
    {
        try {
            $this->manager->detach('auth');
            $this->manager->uninstall('auth');
        } catch (\Throwable) {
        }
    }

    public function test_public_login_card_renders_remember_me_checkbox(): void
    {
        $this->session->start();
        $req = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/auth/login'), ['Accept' => 'text/html']))
            ->withCookieParams(['sid' => $this->session->id()]);
        $resp = $this->kernel->handle($req);

        self::assertSame(HttpStatus::OK->value, $resp->getStatusCode());
        $html = (string) $resp->getBody();
        self::assertStringContainsString('name="remember"', $html);
        self::assertStringContainsString('Remember me', $html);
    }

    public function test_public_login_with_remember_me_sets_cookie_and_auto_authenticates(): void
    {
        $this->session->start();
        $adminUser = $this->users->findByEmail('admin@example.com') ?? $this->users->findByEmail('admin');
        if ($adminUser instanceof User) {
            $this->users->save($adminUser->fill([UserColumn::EMAIL->value => 'admin@example.com']));
        }

        $loginReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/auth/login/submit'), ['Accept' => 'text/html']))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody([
                'email' => 'admin@example.com',
                'password' => 'admin',
                'remember' => '1',
            ]);

        $loginResp = $this->kernel->handle($loginReq);
        self::assertSame(HttpStatus::FOUND->value, $loginResp->getStatusCode());

        $cookieHeaders = $loginResp->getHeader('Set-Cookie');
        $rememberCookie = null;
        foreach ($cookieHeaders as $header) {
            if (str_contains($header, RememberMeService::COOKIE_NAME . '=')) {
                $rememberCookie = $header;
                break;
            }
        }
        self::assertNotNull($rememberCookie, 'Public login must set remember cookie');
        self::assertStringContainsString('Max-Age=' . RememberMeService::DEFAULT_TTL, $rememberCookie);

        preg_match('/' . RememberMeService::COOKIE_NAME . '=([^;]+)/', $rememberCookie, $matches);
        $rawVal = $matches[1] ?? '';
        self::assertNotEmpty($rawVal);
        $cookieValue = urldecode($rawVal);
        [$selector] = explode(':', $cookieValue, 2);

        $dbToken = $this->tokens->findBySelector($selector);
        self::assertNotNull($dbToken);

        $freshSession = $this->app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $freshSession);
        $freshSession->start();

        $pageReq = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/dashboard'), ['Accept' => 'text/html']))
            ->withCookieParams([
                'sid' => $freshSession->id(),
                RememberMeService::COOKIE_NAME => $cookieValue,
            ]);

        $pageResp = $this->kernel->handle($pageReq);
        self::assertSame(HttpStatus::OK->value, $pageResp->getStatusCode());
    }

    public function test_public_logout_revokes_remember_token(): void
    {
        $this->session->start();
        $adminUser = $this->users->findByEmail('admin@example.com') ?? $this->users->findByEmail('admin');
        if ($adminUser instanceof User) {
            $this->users->save($adminUser->fill([UserColumn::EMAIL->value => 'admin@example.com']));
        }

        $loginReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/auth/login/submit'), ['Accept' => 'text/html']))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody([
                'email' => 'admin@example.com',
                'password' => 'admin',
                'remember' => '1',
            ]);

        $loginResp = $this->kernel->handle($loginReq);
        $rawCookie = '';
        foreach ($loginResp->getHeader('Set-Cookie') as $h) {
            if (str_contains($h, RememberMeService::COOKIE_NAME . '=')) {
                preg_match('/' . RememberMeService::COOKIE_NAME . '=([^;]+)/', $h, $m);
                $rawCookie = urldecode($m[1] ?? '');
                break;
            }
        }
        self::assertNotEmpty($rawCookie);
        [$selector] = explode(':', $rawCookie, 2);

        $logoutReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/auth/logout'), ['Accept' => 'text/html']))
            ->withCookieParams([
                'sid' => $this->session->id(),
                RememberMeService::COOKIE_NAME => $rawCookie,
            ])
            ->withHeader('X-CSRF-Token', $this->csrf->token());

        $logoutResp = $this->kernel->handle($logoutReq);
        self::assertSame(HttpStatus::FOUND->value, $logoutResp->getStatusCode());
        self::assertNull($this->tokens->findBySelector($selector));
    }
}
