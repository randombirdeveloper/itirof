<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Contracts\AuthorizerInterface;
use App\Contracts\CacheStoreInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SessionInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\HttpStatus;
use App\Enums\PermissionKey;
use App\Enums\SessionKey;
use App\Enums\UserStatus;
use App\Exceptions\AuthorizationException;
use App\Http\Message\Response;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use App\Middleware\AuthorizationMiddleware;
use App\Services\UserService;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class RbacAndIdorFeatureTest extends TestCase
{
    private Application $app;
    private ConnectionManager $connection;
    private RoleRepositoryInterface $roles;
    private UserRepositoryInterface $users;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        $this->connection = $conn;
        BaseEntity::setConnection($this->connection);

        $roles = $this->app->container()->get(RoleRepositoryInterface::class);
        self::assertInstanceOf(RoleRepositoryInterface::class, $roles);
        $this->roles = $roles;

        $users = $this->app->container()->get(UserRepositoryInterface::class);
        self::assertInstanceOf(UserRepositoryInterface::class, $users);
        $this->users = $users;

        $runner = $this->app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $runner->migrate(dirname(__DIR__, 3) . '/database/migrations');

        $cache = $this->app->container()->get(CacheStoreInterface::class);
        if ($cache instanceof CacheStoreInterface) {
            $cache->clear();
        }
    }

    public function testDefaultDenyAndRoleBasedPermissionWithCacheInvalidation(): void
    {
        $authorizer = $this->app->container()->get(AuthorizerInterface::class);
        self::assertInstanceOf(AuthorizerInterface::class, $authorizer);

        $user = $this->createUser('member@example.com');
        $userId = (int) $user->id();

        self::assertFalse($authorizer->can($userId, PermissionKey::USER_VIEW));

        $adminUser = $this->createUser('admin@example.com');
        $adminId = (int) $adminUser->id();

        $permView = $this->createPermission(PermissionKey::USER_VIEW);
        $permAssign = $this->createPermission(PermissionKey::ROLE_ASSIGN);

        $adminRole = $this->createRole('admin');
        $this->roles->grantPermission((int) $adminRole->id(), (int) $permView->id());
        $this->roles->grantPermission((int) $adminRole->id(), (int) $permAssign->id());
        $this->users->assignRole($adminId, (int) $adminRole->id());

        $viewerRole = $this->createRole('viewer');
        $this->roles->grantPermission((int) $viewerRole->id(), (int) $permView->id());

        $authorizer->assignRole($adminId, $userId, 'viewer');

        self::assertTrue($authorizer->can($userId, PermissionKey::USER_VIEW));
    }

    public function testPrivilegeEscalationPreventionBlocksGrantingUnheldPermissions(): void
    {
        $authorizer = $this->app->container()->get(AuthorizerInterface::class);
        self::assertInstanceOf(AuthorizerInterface::class, $authorizer);

        $actor = $this->createUser('moderator@example.com');
        $target = $this->createUser('target@example.com');
        $actorId = (int) $actor->id();
        $targetId = (int) $target->id();

        $permAssign = $this->createPermission(PermissionKey::ROLE_ASSIGN);
        $permSystemManage = $this->createPermission(PermissionKey::SYSTEM_MANAGE);

        $modRole = $this->createRole('moderator');
        $this->roles->grantPermission((int) $modRole->id(), (int) $permAssign->id());
        $this->users->assignRole($actorId, (int) $modRole->id());

        $superRole = $this->createRole('superadmin');
        $this->roles->grantPermission((int) $superRole->id(), (int) $permSystemManage->id());

        $this->expectException(AuthorizationException::class);
        $authorizer->assignRole($actorId, $targetId, 'superadmin');
    }

    public function testAuthorizationMiddlewareEnforcesPermission(): void
    {
        $authorizer = $this->app->container()->get(AuthorizerInterface::class);
        self::assertInstanceOf(AuthorizerInterface::class, $authorizer);

        $user = $this->createUser('editor@example.com');
        $userId = (int) $user->id();

        $middleware = new AuthorizationMiddleware($authorizer);
        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(HttpStatus::OK->value);
            }
        };

        $request = (new ServerRequest('GET', new Uri('http://localhost/admin')))
            ->withAttribute('user_id', $userId)
            ->withAttribute('required_permission', PermissionKey::EXTENSION_MANAGE->value);

        $this->expectException(AuthorizationException::class);
        $middleware->process($request, $handler);
    }

    public function testObjectLevelOwnershipPreventsIdorAndAllowsOwnerOrAdmin(): void
    {
        $userA = $this->createUser('alice@example.com');
        $userB = $this->createUser('bob@example.com');
        $admin = $this->createUser('root@example.com');

        $userAId = (int) $userA->id();
        $userBId = (int) $userB->id();
        $adminId = (int) $admin->id();

        $permView = $this->createPermission(PermissionKey::USER_VIEW);
        $adminRole = $this->createRole('sysadmin');
        $this->roles->grantPermission((int) $adminRole->id(), (int) $permView->id());
        $this->users->assignRole($adminId, (int) $adminRole->id());

        $userService = $this->app->container()->get(UserService::class);
        self::assertInstanceOf(UserService::class, $userService);

        $ownProfile = $userService->getProfile($userAId, $userAId);
        self::assertSame('alice@example.com', $ownProfile->email);

        $adminViewProfile = $userService->getProfile($adminId, $userBId);
        self::assertSame('bob@example.com', $adminViewProfile->email);

        $session = $this->app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $sid = $session->start();
        $session->set(SessionKey::USER_ID, $userAId);

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);

        $ownResponse = $kernel->handle(new ServerRequest(
            'GET',
            new Uri('http://localhost/en/users/' . $userAId),
            cookieParams: ['sid' => $sid],
        ));
        self::assertSame(HttpStatus::OK->value, $ownResponse->getStatusCode());
        self::assertStringContainsString('alice@example.com', (string) $ownResponse->getBody());

        $idorResponse = $kernel->handle(new ServerRequest(
            'GET',
            new Uri('http://localhost/en/users/' . $userBId),
            cookieParams: ['sid' => $sid],
        ));
        self::assertSame(HttpStatus::FORBIDDEN->value, $idorResponse->getStatusCode());
    }

    public function testSelfRoleAssignmentAndSuspendedUserPermissionsAreBlocked(): void
    {
        $authorizer = $this->app->container()->get(AuthorizerInterface::class);
        self::assertInstanceOf(AuthorizerInterface::class, $authorizer);

        $actor = $this->createUser('selfassign@example.com');
        $actorId = (int) $actor->id();
        $permAssign = $this->createPermission(PermissionKey::ROLE_ASSIGN);
        $role = $this->createRole('manager');
        $this->roles->grantPermission((int) $role->id(), (int) $permAssign->id());
        $this->users->assignRole($actorId, (int) $role->id());

        self::assertTrue($authorizer->can($actorId, PermissionKey::ROLE_ASSIGN));
        $actor->update(['status' => UserStatus::BANNED->value]);
        $authorizer->invalidateUser($actorId);
        self::assertFalse($authorizer->can($actorId, PermissionKey::ROLE_ASSIGN));

        $actor->update(['status' => UserStatus::ACTIVE->value]);
        $authorizer->invalidateUser($actorId);
        $this->expectException(AuthorizationException::class);
        $authorizer->assignRole($actorId, $actorId, 'manager');
    }

    private function createUser(string $email): User
    {
        $user = new User([
            'name' => 'Test User',
            'email' => $email,
            'password_hash' => password_hash('ValidPass123!', PASSWORD_ARGON2ID),
            'status' => UserStatus::ACTIVE->value,
            'locale' => 'en',
        ]);
        $user->save();

        return $user;
    }

    private function createRole(string $slug): Role
    {
        $role = new Role([
            'slug' => $slug,
            'name_key' => 'enums.role.' . $slug,
        ]);
        $role->save();

        return $role;
    }

    private function createPermission(PermissionKey $key): Permission
    {
        $perm = new Permission([
            'key_name' => $key->value,
            'extension' => null,
        ]);
        $perm->save();

        return $perm;
    }
}
