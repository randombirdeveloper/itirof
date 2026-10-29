<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CacheStoreInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SchedulerInterface;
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
use DateTimeImmutable;
use Extensions\Backup\Enums\BackupPermission;
use Extensions\Backup\Repositories\BackupArchiveRepository;
use Extensions\Backup\Services\BackupService;
use PHPUnit\Framework\TestCase;

final class BackupExtensionFeatureTest extends TestCase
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
        $extManager->install('backup');
        $extManager->attach('backup');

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

    public function testEncryptedBackupCreationDecryptionRetentionPruningScheduledTaskAndRbac(): void
    {
        $member = $this->createUserWithPermissions('member-bk@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
        ]);
        $this->loginAs($member);

        $forbidden = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/backups')))
                ->withCookieParams(['sid' => $this->session->id()]),
        );
        self::assertSame(HttpStatus::FORBIDDEN->value, $forbidden->getStatusCode());

        $admin = $this->createUserWithPermissions('admin-bk@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
            BackupPermission::VIEW->value,
            BackupPermission::CREATE->value,
            BackupPermission::DELETE->value,
            BackupPermission::SETTINGS->value,
        ]);
        $this->loginAs($admin);

        $adminIndex = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/backups')))
                ->withCookieParams(['sid' => $this->session->id()]),
        );
        self::assertSame(HttpStatus::OK->value, $adminIndex->getStatusCode());
        self::assertStringContainsString('Backup &amp; Recovery Manager', (string) $adminIndex->getBody());

        $settingsResp = $this->kernel->handle(
            (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/backups/settings')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('X-CSRF-Token', $this->csrf->token())
                ->withHeader('Accept', 'application/json')
                ->withParsedBody([
                    'retention_count' => 2,
                    'cron_expression' => '0 3 * * *',
                    'auto_prune' => '1',
                ]),
        );
        self::assertSame(HttpStatus::OK->value, $settingsResp->getStatusCode());

        $createResp = $this->kernel->handle(
            (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/backups/create')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('X-CSRF-Token', $this->csrf->token())
                ->withHeader('Accept', 'application/json')
                ->withParsedBody(['label' => 'release-v2']),
        );
        self::assertSame(HttpStatus::CREATED->value, $createResp->getStatusCode());
        $createPayload = json_decode((string) $createResp->getBody(), true);
        self::assertIsArray($createPayload);
        $data = $createPayload['data'] ?? [];
        self::assertIsArray($data);
        $archiveId = is_int($data['id'] ?? null) ? $data['id'] : 0;
        self::assertGreaterThan(0, $archiveId);

        $archiveRow = (new BackupArchiveRepository())->findById($archiveId);
        self::assertNotNull($archiveRow);

        $backupService = $this->app->container()->get(BackupService::class);
        self::assertInstanceOf(BackupService::class, $backupService);
        $decrypted = $backupService->verifyAndDecrypt($archiveRow);
        self::assertIsArray($decrypted);
        $manifest = is_array($decrypted['manifest'] ?? null) ? $decrypted['manifest'] : [];
        self::assertSame('release-v2', $manifest['label'] ?? null);
        $ndjson = is_string($decrypted['ndjson'] ?? null) ? $decrypted['ndjson'] : '';
        self::assertStringContainsString('admin-bk@example.com', $ndjson);

        $scheduler = $this->app->container()->get(SchedulerInterface::class);
        self::assertInstanceOf(SchedulerInterface::class, $scheduler);
        $executed = $scheduler->runDue(new DateTimeImmutable('2026-10-29 03:00:00'));
        self::assertContains('backup.scheduled', $executed);

        $backupService->createArchive('third-archive', $admin->id());
        self::assertSame(2, $backupService->countArchives());

        $remaining = (new BackupArchiveRepository())->findRecent(10);
        $firstRemaining = $remaining->first();
        self::assertNotNull($firstRemaining);

        $deleteResp = $this->kernel->handle(
            (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/backups/delete')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('X-CSRF-Token', $this->csrf->token())
                ->withHeader('Accept', 'application/json')
                ->withParsedBody(['id' => $firstRemaining->id()]),
        );
        self::assertSame(HttpStatus::OK->value, $deleteResp->getStatusCode());
        self::assertSame(1, $backupService->countArchives());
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
            UserColumn::NAME->value => 'Backup Tester',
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
