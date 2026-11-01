<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Config\FileConfig;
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
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use App\Security\RememberMeService;
use PHPUnit\Framework\TestCase;

final class AdminRememberMeAndResetFeatureTest extends TestCase
{
    private Application $app;
    private HttpKernelInterface $kernel;
    private SessionInterface $session;
    private CsrfGuardInterface $csrf;
    private RememberTokenRepositoryInterface $tokens;
    private UserRepositoryInterface $users;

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
    }

    public function test_admin_login_with_remember_me_sets_cookie_and_auto_authenticates(): void
    {
        $this->session->start();
        $loginReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/sign-in/submit'), ['Accept' => 'text/html']))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody(['email' => 'admin', 'password' => 'admin', 'remember' => '1']);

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
        self::assertNotNull($rememberCookie, 'Remember cookie must be set on login');
        self::assertStringContainsString('Max-Age=' . RememberMeService::DEFAULT_TTL, $rememberCookie);
        self::assertStringContainsString('HttpOnly', $rememberCookie);

        preg_match('/' . RememberMeService::COOKIE_NAME . '=([^;]+)/', $rememberCookie, $matches);
        $rawVal = $matches[1] ?? '';
        self::assertNotEmpty($rawVal);
        $cookieValue = urldecode($rawVal);
        [$selector] = explode(':', $cookieValue, 2);

        $dbToken = $this->tokens->findBySelector($selector);
        self::assertNotNull($dbToken);
        self::assertSame(1, $dbToken->userId());

        $newSession = $this->app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $newSession);
        $newSession->start();

        $autoLoginReq = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/dashboard'), ['Accept' => 'text/html']))
            ->withCookieParams([
                'sid' => $newSession->id(),
                RememberMeService::COOKIE_NAME => $cookieValue,
            ]);

        $dashboardResp = $this->kernel->handle($autoLoginReq);
        self::assertSame(HttpStatus::OK->value, $dashboardResp->getStatusCode());
        self::assertStringContainsString('dashboard', strtolower((string) $dashboardResp->getBody()));

        $rotatedHeaders = $dashboardResp->getHeader('Set-Cookie');
        $hasRotatedCookie = false;
        foreach ($rotatedHeaders as $header) {
            if (str_contains($header, RememberMeService::COOKIE_NAME . '=')) {
                $hasRotatedCookie = true;
                break;
            }
        }
        self::assertTrue($hasRotatedCookie, 'Remember cookie must be rolled/rotated on auto-login');
    }

    public function test_admin_logout_revokes_remember_token_and_clears_cookie(): void
    {
        $this->session->start();
        $loginReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/sign-in/submit'), ['Accept' => 'text/html']))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody(['email' => 'admin', 'password' => 'admin', 'remember' => '1']);

        $loginResp = $this->kernel->handle($loginReq);
        $cookieHeaders = $loginResp->getHeader('Set-Cookie');
        $rawCookie = '';
        foreach ($cookieHeaders as $header) {
            if (str_contains($header, RememberMeService::COOKIE_NAME . '=')) {
                preg_match('/' . RememberMeService::COOKIE_NAME . '=([^;]+)/', $header, $m);
                $rawCookie = urldecode($m[1] ?? '');
                break;
            }
        }
        self::assertNotEmpty($rawCookie);
        [$selector] = explode(':', $rawCookie, 2);

        $logoutReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/sign-out'), ['Accept' => 'text/html']))
            ->withCookieParams([
                'sid' => $this->session->id(),
                RememberMeService::COOKIE_NAME => $rawCookie,
            ])
            ->withHeader('X-CSRF-Token', $this->csrf->token());

        $logoutResp = $this->kernel->handle($logoutReq);
        self::assertSame(HttpStatus::FOUND->value, $logoutResp->getStatusCode());

        $clearedCookie = false;
        foreach ($logoutResp->getHeader('Set-Cookie') as $h) {
            if (str_contains($h, RememberMeService::COOKIE_NAME . '=deleted')) {
                $clearedCookie = true;
                break;
            }
        }
        self::assertTrue($clearedCookie);
        self::assertNull($this->tokens->findBySelector($selector));
    }

    public function test_admin_forgot_password_and_reset_workflow(): void
    {
        $forgotPage = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/forgot-password'), ['Accept' => 'text/html']));
        self::assertSame(HttpStatus::OK->value, $forgotPage->getStatusCode());
        self::assertStringContainsString('data-admin-auth-card="forgot-password"', (string) $forgotPage->getBody());

        $this->session->start();
        $adminUser = $this->users->findByEmail('admin@example.com') ?? $this->users->findByEmail('admin');
        if ($adminUser instanceof User) {
            $this->users->save($adminUser->fill([UserColumn::EMAIL->value => 'admin@example.com']));
        }

        $requestReset = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/forgot-password/submit'), ['Accept' => 'text/html']))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody(['email' => 'admin@example.com']);

        $requestResp = $this->kernel->handle($requestReset);
        self::assertSame(HttpStatus::OK->value, $requestResp->getStatusCode());
        $body = (string) $requestResp->getBody();
        self::assertStringContainsString('token=', $body);

        preg_match('/token=([0-9a-f]{64})/i', $body, $tokenMatches);
        $plainToken = $tokenMatches[1] ?? '';
        self::assertSame(64, strlen($plainToken));

        $resetPage = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/reset-password?token=' . $plainToken), ['Accept' => 'text/html']));
        self::assertSame(HttpStatus::OK->value, $resetPage->getStatusCode());
        self::assertStringContainsString('data-admin-auth-card="reset-password"', (string) $resetPage->getBody());

        $confirmReset = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/reset-password/submit'), ['Accept' => 'text/html']))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody([
                'token' => $plainToken,
                'password' => 'BrandNewStrongPassword123!',
                'confirm_password' => 'BrandNewStrongPassword123!',
            ]);

        $confirmResp = $this->kernel->handle($confirmReset);
        self::assertSame(HttpStatus::FOUND->value, $confirmResp->getStatusCode());

        $newLogin = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/sign-in/submit'), ['Accept' => 'text/html']))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody(['email' => 'admin@example.com', 'password' => 'BrandNewStrongPassword123!']);

        $newLoginResp = $this->kernel->handle($newLogin);
        self::assertSame(HttpStatus::FOUND->value, $newLoginResp->getStatusCode());
    }

    public function test_login_card_renders_remember_me_and_forgot_password_link(): void
    {
        $loginPage = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/sign-in'), ['Accept' => 'text/html']));
        self::assertSame(HttpStatus::OK->value, $loginPage->getStatusCode());
        $html = (string) $loginPage->getBody();

        self::assertStringContainsString('name="remember"', $html);
        self::assertStringContainsString('admin-auth-forgot-link', $html);
        self::assertStringContainsString('/en/admin/forgot-password', $html);
    }
}
