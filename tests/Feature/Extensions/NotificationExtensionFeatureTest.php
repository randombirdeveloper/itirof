<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HookDispatcherInterface;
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
use App\Enums\HookName;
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
use Extensions\Notification\Enums\NotificationPermission;
use PHPUnit\Framework\TestCase;

final class NotificationExtensionFeatureTest extends TestCase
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
        $extManager->install('notification');
        $extManager->attach('notification');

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

    public function testNotificationHookFeedEtagPreferencesAndAdminBroadcast(): void
    {
        $member = $this->createUserWithPermissions('member@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
        ]);
        $memberId = (int) $member->id();
        self::assertGreaterThan(0, $memberId);

        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);
        $hooks->dispatch(HookName::NOTIFICATION_DISPATCH, [
            'recipient_user_id' => $memberId,
            'type' => 'comment',
            'title' => 'New Comment',
            'body' => 'Someone commented on your confession.',
            'target_url' => '/en/confessions',
        ]);

        $this->loginAs($member);

        $feedResp = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/notifications/feed')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('Accept', 'application/json'),
        );
        self::assertSame(HttpStatus::OK->value, $feedResp->getStatusCode());
        $etag = $feedResp->getHeaderLine('ETag');
        self::assertNotSame('', $etag);
        $feedData = json_decode((string) $feedResp->getBody(), true);
        self::assertIsArray($feedData);
        $data = $feedData['data'] ?? [];
        self::assertIsArray($data);
        self::assertSame(1, $data['unread_count'] ?? null);
        $items = $data['items'] ?? [];
        self::assertIsArray($items);
        $first = $items[0] ?? [];
        self::assertIsArray($first);
        $notifId = is_int($first['id'] ?? null) ? $first['id'] : 0;
        self::assertGreaterThan(0, $notifId);

        $notModResp = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/notifications/feed')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('If-None-Match', $etag),
        );
        self::assertSame(304, $notModResp->getStatusCode());

        $readResp = $this->kernel->handle(
            (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/notifications/read')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('X-CSRF-Token', $this->csrf->token())
                ->withHeader('Accept', 'application/json')
                ->withParsedBody(['id' => $notifId]),
        );
        self::assertSame(HttpStatus::OK->value, $readResp->getStatusCode());

        $prefResp = $this->kernel->handle(
            (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/notifications/preferences')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('X-CSRF-Token', $this->csrf->token())
                ->withHeader('Accept', 'application/json')
                ->withParsedBody(['mute_comments' => 1, 'mute_reactions' => 0, 'mute_system' => 0]),
        );
        self::assertSame(HttpStatus::OK->value, $prefResp->getStatusCode());

        $hooks->dispatch(HookName::NOTIFICATION_DISPATCH, [
            'recipient_user_id' => $memberId,
            'type' => 'comment',
            'title' => 'Muted Comment',
            'body' => 'Should be muted.',
        ]);

        $feedAfterMute = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/notifications/feed')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('Accept', 'application/json'),
        );
        $afterBody = json_decode((string) $feedAfterMute->getBody(), true);
        self::assertIsArray($afterBody);
        $afterData = $afterBody['data'] ?? [];
        self::assertIsArray($afterData);
        self::assertSame(0, $afterData['unread_count'] ?? null);

        $forbidden = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/notifications')))
                ->withCookieParams(['sid' => $this->session->id()]),
        );
        self::assertSame(HttpStatus::FORBIDDEN->value, $forbidden->getStatusCode());

        $admin = $this->createUserWithPermissions('notif-admin@example.com', [
            PermissionKey::ADMIN_ACCESS->value,
            NotificationPermission::VIEW->value,
            NotificationPermission::MANAGE->value,
        ]);
        $this->loginAs($admin);

        $adminIndex = $this->kernel->handle(
            (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/notifications')))
                ->withCookieParams(['sid' => $this->session->id()]),
        );
        self::assertSame(HttpStatus::OK->value, $adminIndex->getStatusCode());
        self::assertStringContainsString('Notification Center Manager', (string) $adminIndex->getBody());

        $broadcastResp = $this->kernel->handle(
            (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/notifications/broadcast')))
                ->withCookieParams(['sid' => $this->session->id()])
                ->withHeader('X-CSRF-Token', $this->csrf->token())
                ->withHeader('Accept', 'application/json')
                ->withParsedBody([
                    'title' => 'System Maintenance',
                    'body' => 'Planned maintenance tonight.',
                    'recipient_user_id' => $memberId,
                    'target_url' => '/en/confessions',
                ]),
        );
        self::assertSame(HttpStatus::CREATED->value, $broadcastResp->getStatusCode());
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
            UserColumn::NAME->value => 'Notification Tester',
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
        $cache = $this->app->container()->get(\App\Contracts\CacheStoreInterface::class);
        if ($cache instanceof \App\Contracts\CacheStoreInterface) {
            $cache->setContext('localhost', Locale::EN);
        }
        $this->session->start();
        $this->session->set(SessionKey::USER_ID, $user->id());
        $this->session->set(SessionKey::LAST_ACTIVE_AT, time());
        $this->session->set(SessionKey::CREATED_AT, time());
        $this->csrf->token();
    }
}

