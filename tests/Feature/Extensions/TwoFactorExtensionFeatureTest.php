<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\ConfigRepository;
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
use Extensions\TwoFactor\Enums\TwoFactorPermission;
use Extensions\TwoFactor\Repositories\TwoFactorSecretRepository;
use Extensions\TwoFactor\Services\TotpCipher;
use Extensions\TwoFactor\Services\TwoFactorService;
use PHPUnit\Framework\TestCase;

final class TwoFactorExtensionFeatureTest extends TestCase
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
        $runner->migrate(FileConfig::resolve(FileConfig::MIGRATIONS));

        $extManager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $extManager);
        $extManager->install('two-factor');
        $extManager->attach('two-factor');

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

    public function testTotpCipherEncryptsSecretAndEnforcesReplayProtection(): void
    {
        $cipher = new TotpCipher(new ConfigRepository());
        $secret = $cipher->generateSecret();
        self::assertSame(32, strlen($secret));

        $encrypted = $cipher->encryptSecret($secret);
        self::assertNotSame($secret, $encrypted);
        self::assertSame($secret, $cipher->decryptSecret($encrypted));

        $window = $cipher->currentWindow(1_700_000_000);
        $code = $cipher->codeForWindow($secret, $window);
        self::assertSame(6, strlen($code));

        $matchedWindow = $cipher->verifyCode($secret, $code, 0, 1_700_000_000);
        self::assertSame($window, $matchedWindow);

        $replayed = $cipher->verifyCode($secret, $code, $matchedWindow, 1_700_000_000);
        self::assertNull($replayed);
    }

    public function testEnrollmentAuthChallengeTotpVerificationRecoveryCodeAndAdminReset(): void
    {
        $member = $this->createUserWithPermissions('member2fa@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
        ]);
        $memberId = $member->id() ?? 0;
        self::assertGreaterThan(0, $memberId);

        $this->loginAs($member);

        $enrollResponse = $this->kernel->handle(
            (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/two-factor/enroll')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('X-CSRF-Token', $this->csrf->token())
                ->withHeader('Accept', 'application/json')
                ->withParsedBody(['code' => '']),
        );
        self::assertSame(HttpStatus::CREATED->value, $enrollResponse->getStatusCode());

        $enrollPayload = json_decode((string) $enrollResponse->getBody(), true);
        self::assertIsArray($enrollPayload);
        $data = $enrollPayload['data'] ?? [];
        self::assertIsArray($data);
        $base32Secret = is_string($data['secret'] ?? null) ? $data['secret'] : '';
        $recoveryCodes = is_array($data['recovery_codes'] ?? null) ? $data['recovery_codes'] : [];
        self::assertNotSame('', $base32Secret);
        self::assertCount(8, $recoveryCodes);

        $secretRow = (new TwoFactorSecretRepository())->findConfirmedByUser($memberId);
        self::assertNotNull($secretRow);
        self::assertStringNotContainsString($base32Secret, $secretRow->secretCipher());

        $auth = $this->app->container()->get(AuthServiceInterface::class);
        self::assertInstanceOf(AuthServiceInterface::class, $auth);
        $auth->logout();

        $auth->attemptLogin('member2fa@example.com', 'Password123!', '127.0.0.1');
        self::assertNull($this->session->get(SessionKey::USER_ID));
        $pending = $this->session->get(SessionKey::AUTH_PENDING_USER);
        self::assertSame($memberId, is_numeric($pending) ? (int) $pending : 0);

        $cipher = $this->app->container()->get(TotpCipher::class);
        self::assertInstanceOf(TotpCipher::class, $cipher);
        $validCode = $cipher->codeForWindow($base32Secret, $cipher->currentWindow());

        $verifyResponse = $this->kernel->handle(
            (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/two-factor/verify')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('X-CSRF-Token', $this->csrf->token())
                ->withHeader('Accept', 'application/json')
                ->withParsedBody(['code' => $validCode]),
        );
        self::assertSame(HttpStatus::OK->value, $verifyResponse->getStatusCode());
        $loggedInId = $this->session->get(SessionKey::USER_ID);
        self::assertSame($memberId, is_numeric($loggedInId) ? (int) $loggedInId : 0);
        self::assertNull($this->session->get(SessionKey::AUTH_PENDING_USER));

        $twoFactorService = $this->app->container()->get(TwoFactorService::class);
        self::assertInstanceOf(TwoFactorService::class, $twoFactorService);
        self::assertFalse($twoFactorService->verifyForUser($memberId, $validCode));

        $firstRecovery = is_string($recoveryCodes[0] ?? null) ? $recoveryCodes[0] : '';
        self::assertNotSame('', $firstRecovery);
        self::assertTrue($twoFactorService->verifyForUser($memberId, $firstRecovery));
        self::assertFalse($twoFactorService->verifyForUser($memberId, $firstRecovery));

        $forbidden = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/two-factor')))
                ->withCookieParams(['sid' => $this->session->id()]),
        );
        self::assertSame(HttpStatus::FORBIDDEN->value, $forbidden->getStatusCode());

        $admin = $this->createUserWithPermissions('admin2fa@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
            TwoFactorPermission::VIEW->value,
            TwoFactorPermission::MANAGE->value,
        ]);
        $this->loginAs($admin);

        $adminIndex = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/two-factor')))
                ->withCookieParams(['sid' => $this->session->id()]),
        );
        self::assertSame(HttpStatus::OK->value, $adminIndex->getStatusCode());
        self::assertStringContainsString('Two-Factor Authentication', (string) $adminIndex->getBody());

        $resetResponse = $this->kernel->handle(
            (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/two-factor/reset-user')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('X-CSRF-Token', $this->csrf->token())
                ->withHeader('Accept', 'application/json')
                ->withParsedBody(['user_id' => $memberId]),
        );
        self::assertSame(HttpStatus::OK->value, $resetResponse->getStatusCode());
        self::assertFalse($twoFactorService->isChallengeRequired($memberId));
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
            UserColumn::NAME->value => '2FA Tester',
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
    }
}
