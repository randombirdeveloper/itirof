<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Cache\FileCache;
use App\Cache\RedisCache;
use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Console\Commands\CacheClearCommand;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Database\MigrationRunner;
use App\Entities\AuditLog;
use App\Entities\User;
use App\Enums\CacheDriver;
use App\Enums\CacheKey;
use App\Enums\ConfigKey;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Exceptions\AuthenticationException;
use App\Exceptions\CsrfException;
use App\Exceptions\RateLimitException;
use App\Http\Message\ServerRequest;
use App\Kernel\Application;
use App\Security\CsrfGuard;
use App\Security\RateLimiter;
use App\Security\SessionManager;
use App\Services\AuthService;
use App\Services\EmailVerificationService;
use App\Services\PasswordResetService;
use PHPUnit\Framework\TestCase;

final class SecurityCoreUnitTest extends TestCase
{
    public function test_redis_cache_psr16_and_host_locale_key_isolation(): void
    {
        $config = new ConfigRepository(['redis.host' => '127.0.0.1', 'redis.port' => 6379, 'redis.database' => 2]);
        $instanceA = new RedisCache($config);
        $instanceB = new RedisCache($config);
        $instanceA->clear();

        $instanceA->setContext('site-a.example.com', Locale::EN);
        $instanceA->setScoped(CacheKey::VIEW, 'homepage', 'EN_CONTENT', 60);

        $instanceB->setContext('site-a.example.com', Locale::TR);
        self::assertNull($instanceB->getScoped(CacheKey::VIEW, 'homepage'));

        $instanceB->setContext('site-b.example.com', Locale::EN);
        self::assertNull($instanceB->getScoped(CacheKey::VIEW, 'homepage'));

        $instanceB->setContext('site-a.example.com', Locale::EN);
        self::assertSame('EN_CONTENT', $instanceB->getScoped(CacheKey::VIEW, 'homepage'));
        self::assertSame(1, $instanceA->incrementScoped(CacheKey::RATE_LIMIT, 'ip_1', 60));
        self::assertSame(2, $instanceB->incrementScoped(CacheKey::RATE_LIMIT, 'ip_1', 60));
        self::assertSame(1, $instanceA->deleteByPrefix('site-a.example.com.en.view.'));
        self::assertNull($instanceB->getScoped(CacheKey::VIEW, 'homepage'));

        $driver = new class {
            public array $data = [];
            public array $ttls = [];

            public function setex(string $key, int $ttl, string $val): bool
            {
                $this->data[$key] = $val;
                $this->ttls[$key] = $ttl;

                return true;
            }

            public function get(string $key): string|false
            {
                $val = $this->data[$key] ?? null;

                return is_string($val) ? $val : false;
            }

            public function incr(string $key): int
            {
                $raw = $this->data[$key] ?? 0;
                $next = (is_numeric($raw) ? (int) $raw : 0) + 1;
                $this->data[$key] = (string) $next;

                return $next;
            }

            public function expire(string $key, int $ttl): bool
            {
                $this->ttls[$key] = $ttl;

                return true;
            }

            public function ttl(string $key): int
            {
                $val = $this->ttls[$key] ?? null;

                return is_int($val) ? $val : -1;
            }
        };

        $clientA = new RedisCache($config, $driver);
        $clientB = new RedisCache($config, $driver);
        $clientA->setScoped(CacheKey::SESSION, 'sid123', ['uid' => 7], 120);
        self::assertSame(['uid' => 7], $clientB->getScoped(CacheKey::SESSION, 'sid123'));
        self::assertSame(1, $clientA->incrementScoped(CacheKey::RATE_LIMIT, 'auth', 90));
        self::assertSame(2, $clientB->incrementScoped(CacheKey::RATE_LIMIT, 'auth', 90));
        self::assertSame(90, $driver->ttls['localhost.en.rate_limit.auth'] ?? null);
    }

    public function test_session_strict_mode_regeneration_timeouts_and_csrf_verification(): void
    {
        $config = new ConfigRepository([
            'security.session_ttl' => 100,
            'security.session_idle_ttl' => 30,
        ]);
        $cache = new RedisCache();
        $session = new SessionManager($cache, $config);

        $firstId = $session->start('uninitialized_attacker_supplied_session_id', 1000);
        self::assertNotSame('uninitialized_attacker_supplied_session_id', $firstId);
        self::assertSame(64, strlen($firstId));
        self::assertFalse($session->isPersisted());
        self::assertNull($cache->getScoped(CacheKey::SESSION, $firstId));

        $session->set('key', 'val');
        self::assertTrue($session->isPersisted());
        self::assertIsArray($cache->getScoped(CacheKey::SESSION, $firstId));
        $regeneratedId = $session->regenerateId(1010);
        self::assertNotSame($firstId, $regeneratedId);
        self::assertSame('val', $session->get('key'));

        $expiredIdleSession = new SessionManager($cache, $config);
        $newIdAfterIdle = $expiredIdleSession->start($regeneratedId, 1050);
        self::assertNotSame($regeneratedId, $newIdAfterIdle);
        self::assertNull($expiredIdleSession->get('key'));

        $cookie = $session->cookieHeader(true);
        self::assertStringContainsString('__Host-sid=', $cookie);
        self::assertStringContainsString('HttpOnly', $cookie);
        self::assertStringContainsString('Secure', $cookie);
        self::assertStringContainsString('SameSite=Lax', $cookie);

        $csrf = new CsrfGuard($session);
        $token = $csrf->token();
        self::assertSame(64, strlen($token));

        $validPost = (new ServerRequest('POST', '/en/home'))->withParsedBody(['_csrf' => $token]);
        $csrf->verifyRequest($validPost);

        try {
            $invalidPost = (new ServerRequest('POST', '/en/home'))->withParsedBody(['_csrf' => 'bad']);
            $csrf->verifyRequest($invalidPost);
            self::fail('Expected CSRF failure');
        } catch (CsrfException $exception) {
            self::assertSame(LangKey::ERROR_CSRF_INVALID, $exception->langKey);
        }
    }

    public function test_auth_service_argon2id_uniform_errors_rehash_password_reset_email_verification_and_audit(): void
    {
        $app = new Application();
        $app->boot();

        $migrations = $app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $migrations);
        $migrations->migrate();

        $auth = $app->container()->get(AuthService::class);
        $resetService = $app->container()->get(PasswordResetService::class);
        $emailVerify = $app->container()->get(EmailVerificationService::class);
        $session = $app->container()->get(SessionManager::class);

        self::assertInstanceOf(AuthService::class, $auth);
        self::assertInstanceOf(PasswordResetService::class, $resetService);
        self::assertInstanceOf(EmailVerificationService::class, $emailVerify);
        self::assertInstanceOf(SessionManager::class, $session);

        $hash = $auth->hashPassword('CorrectHorseBatteryStaple!1');
        self::assertStringStartsWith('$argon2id$', $hash);

        $user = (new User())->fill([
            UserColumn::NAME->value => 'Grace Hopper',
            UserColumn::EMAIL->value => 'grace@example.com',
            UserColumn::PASSWORD_HASH->value => $hash,
            UserColumn::STATUS->value => UserStatus::PENDING,
            UserColumn::LOCALE->value => Locale::EN,
        ])->save();

        try {
            $auth->attemptLogin('unknown@example.com', 'wrong');
            self::fail('Expected unknown user login failure');
        } catch (AuthenticationException $e1) {
            try {
                $auth->attemptLogin('grace@example.com', 'wrong');
                self::fail('Expected wrong password login failure');
            } catch (AuthenticationException $e2) {
                self::assertSame($e1->langKey, $e2->langKey);
                self::assertSame(LangKey::AUTH_LOGIN_FAILED, $e2->langKey);
            }
        }

        try {
            $auth->attemptLogin('grace@example.com', 'CorrectHorseBatteryStaple!1');
            self::fail('Expected inactive account rejection');
        } catch (AuthenticationException $inactiveEx) {
            self::assertSame(LangKey::AUTH_ACCOUNT_INACTIVE, $inactiveEx->langKey);
        }

        $verifyToken = $emailVerify->generateToken($user);
        $verifiedUser = $emailVerify->verifyToken($verifyToken, '127.0.0.1');
        self::assertSame(UserStatus::ACTIVE, $verifiedUser->status());

        $sessionIdBeforeLogin = $session->id();
        $loggedIn = $auth->attemptLogin('grace@example.com', 'CorrectHorseBatteryStaple!1', '127.0.0.1');
        self::assertSame($user->id(), $loggedIn->id());
        self::assertNotSame($sessionIdBeforeLogin, $session->id());

        $resetToken = $resetService->issueToken('grace@example.com', 1800, '127.0.0.1');
        self::assertIsString($resetToken);
        $resetService->resetPassword($resetToken, 'NewStrongPassword!2', '127.0.0.1');

        try {
            $resetService->resetPassword($resetToken, 'AnotherPassword!3', '127.0.0.1');
            self::fail('Expected single-use reset token rejection on second use');
        } catch (AuthenticationException $resetEx) {
            self::assertSame(LangKey::AUTH_PASSWORD_RESET_INVALID, $resetEx->langKey);
        }

        $loggedInWithNew = $auth->attemptLogin('grace@example.com', 'NewStrongPassword!2', '127.0.0.1');
        self::assertSame($user->id(), $loggedInWithNew->id());
        self::assertGreaterThanOrEqual(5, AuditLog::count());
    }

    public function test_rate_limiter_blocks_when_threshold_exceeded(): void
    {
        $limiter = new RateLimiter(new RedisCache());
        self::assertSame(1, $limiter->hit('login:127.0.0.1', 2, 60));
        self::assertSame(0, $limiter->hit('login:127.0.0.1', 2, 60));

        try {
            $limiter->hit('login:127.0.0.1', 2, 60);
            self::fail('Expected rate limit exception');
        } catch (RateLimitException $exception) {
            self::assertSame(LangKey::ERROR_TOO_MANY_REQUESTS, $exception->langKey);
        }

        $pow = new \App\Security\ProofOfWorkGuard(new ConfigRepository(['app.key' => 'test-pow-signing-key-32-characters']));
        $issued = $pow->issueChallenge(2, 300);
        $challengeToken = is_string($issued['challenge'] ?? null) ? $issued['challenge'] : '';
        $solution = $pow->solveChallenge($challengeToken);
        self::assertTrue($pow->verifySolution($challengeToken, $solution));
        self::assertFalse($pow->verifySolution($challengeToken, 'invalid_nonce'));
    }

    public function test_file_cache_ttl_atomic_increment_isolation_and_driver_binding(): void
    {
        $now = 1_700_000_000;
        $clock = static function () use (&$now): int {
            return $now;
        };
        $storeA = new FileCache(new FileConfig(), $clock);
        $storeB = new FileCache(new FileConfig(), $clock);
        $storeA->clear();
        $storeA->setContext('alpha.example.com', Locale::EN);
        $storeA->setScoped(CacheKey::VIEW, 'landing', 'ALPHA_EN', 10);
        $storeB->setContext('alpha.example.com', Locale::TR);
        self::assertNull($storeB->getScoped(CacheKey::VIEW, 'landing'));
        $storeB->setContext('beta.example.com', Locale::EN);
        self::assertNull($storeB->getScoped(CacheKey::VIEW, 'landing'));
        $storeB->setContext('alpha.example.com', Locale::EN);
        self::assertSame('ALPHA_EN', $storeB->getScoped(CacheKey::VIEW, 'landing'));
        $storeA->set('prefix.test.one', 'v1', 60);
        self::assertSame(1, $storeA->deleteByPrefix('prefix.test.'));
        self::assertNull($storeB->get('prefix.test.one'));
        self::assertSame(1, $storeA->incrementScoped(CacheKey::RATE_LIMIT, 'burst', 30));
        self::assertSame(2, $storeB->incrementScoped(CacheKey::RATE_LIMIT, 'burst', 30));
        self::assertSame(3, $storeA->incrementScoped(CacheKey::RATE_LIMIT, 'burst', 30));
        $now += 15;
        self::assertNull($storeB->getScoped(CacheKey::VIEW, 'landing'));
        self::assertSame(3, $storeB->getScoped(CacheKey::RATE_LIMIT, 'burst'));
        $now += 20;
        self::assertSame(1, $storeB->incrementScoped(CacheKey::RATE_LIMIT, 'burst', 30));
        (new CacheClearCommand($storeA))->execute();
        self::assertNull($storeA->getScoped(CacheKey::RATE_LIMIT, 'burst'));

        $app = new Application();
        $app->providers()->registerAll($app->container());
        $config = $app->container()->get(ConfigInterface::class);
        self::assertInstanceOf(ConfigInterface::class, $config);
        $config->set(ConfigKey::CACHE_DRIVER, CacheDriver::FILE->value);
        $app->providers()->bootAll($app->container());
        self::assertInstanceOf(FileCache::class, $app->container()->get(CacheStoreInterface::class));
        self::assertSame(LangKey::CACHE_DRIVER_FILE->value, CacheDriver::FILE->label());
    }
}
