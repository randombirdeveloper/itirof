<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Config\FileConfig;
use App\Contracts\AuthorizerInterface;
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
use App\Entities\EntityCollection;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\CacheKey;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\SessionKey;
use App\Enums\UserColumn;
use App\Enums\UserRelation;
use App\Enums\UserStatus;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class AdminRoleAndUserCrudFeatureTest extends TestCase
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

    public function test_role_diagnostic_matrix_crud_and_system_role_protection(): void
    {
        $superAdmin = $this->seedAdminWithAllCorePermissions('super@example.com');
        $this->loginAs($superAdmin);

        $rolesPage = $this->get('/en/admin/roles');
        self::assertSame(HttpStatus::OK->value, $rolesPage->getStatusCode());
        $rolesHtml = (string) $rolesPage->getBody();
        foreach (['data-role-create-btn', 'data-role-edit="', 'data-role-delete="', 'Assigned Users', 'Granted Capabilities'] as $expected) {
            self::assertStringContainsString($expected, $rolesHtml);
        }

        $createPage = $this->get('/en/admin/roles/create');
        self::assertSame(HttpStatus::OK->value, $createPage->getStatusCode());
        $createHtml = (string) $createPage->getBody();
        foreach (['data-module="AdminRoleEditor"', 'data-role-cat-tab="access"', 'data-role-cat-tab="system"', 'data-role-cat-tab="moderation"', 'data-role-cat-tab="content"', 'data-role-cat-tab="community"', 'ui-select-shell', 'ui-check-switch'] as $expected) {
            self::assertStringContainsString($expected, $createHtml);
        }

        $trCreatePage = $this->get('/tr/yonetim/roller/olustur');
        self::assertSame(HttpStatus::OK->value, $trCreatePage->getStatusCode());
        $trCreateHtml = (string) $trCreatePage->getBody();
        self::assertStringContainsString('Erişim ve Kimlik Yönetimi', $trCreateHtml);
        self::assertStringContainsString('Güvenlik ve Moderasyon', $trCreateHtml);

        $storeResp = $this->post('/en/admin/roles/store', [
            'slug' => 'campus_curator',
            'name_key' => 'Campus Curator',
            'permissions' => [PermissionKey::ADMIN_ACCESS->value, PermissionKey::USER_VIEW->value],
        ]);
        self::assertSame(HttpStatus::OK->value, $storeResp->getStatusCode());

        $dupSlugResp = $this->post('/en/admin/roles/store', ['slug' => 'campus_curator', 'name_key' => 'Duplicate Curator', 'permissions' => []]);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $dupSlugResp->getStatusCode());

        $rolesRepo = $this->app->container()->get(RoleRepositoryInterface::class);
        self::assertInstanceOf(RoleRepositoryInterface::class, $rolesRepo);
        $createdRole = $rolesRepo->findBySlug('campus_curator');
        self::assertInstanceOf(Role::class, $createdRole);
        $roleId = (int) $createdRole->id();

        $editPage = $this->get('/en/admin/roles/edit/' . $roleId);
        self::assertSame(HttpStatus::OK->value, $editPage->getStatusCode());
        $editHtml = (string) $editPage->getBody();
        foreach (['campus_curator', 'Campus Curator', 'data-role-kpi-grid', 'data-role-assigned-users'] as $expected) {
            self::assertStringContainsString($expected, $editHtml);
        }

        $updateResp = $this->post('/en/admin/roles/update', [
            'role_id' => $roleId,
            'slug' => 'senior_curator',
            'name_key' => 'Senior Campus Curator',
            'permissions' => [PermissionKey::ADMIN_ACCESS->value, PermissionKey::AUDIT_VIEW->value],
        ]);
        self::assertSame(HttpStatus::OK->value, $updateResp->getStatusCode());

        $updatedRole = $rolesRepo->findById($roleId);
        self::assertInstanceOf(Role::class, $updatedRole);
        self::assertSame('senior_curator', $updatedRole->get(RoleColumn::SLUG));

        $adminRole = $rolesRepo->findBySlug('admin');
        self::assertInstanceOf(Role::class, $adminRole);
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->post('/en/admin/roles/delete', ['role_id' => (int) $adminRole->id()])->getStatusCode());
        self::assertSame(HttpStatus::OK->value, $this->post('/en/admin/roles/delete', ['role_id' => $roleId])->getStatusCode());
        self::assertNull($rolesRepo->findById($roleId));
    }

    public function test_user_crud_multi_role_assignment_and_extension_permission_auto_grant(): void
    {
        $superAdmin = $this->seedAdminWithAllCorePermissions('admin_crud@example.com');
        $this->loginAs($superAdmin);

        $rolesRepo = $this->app->container()->get(RoleRepositoryInterface::class);
        self::assertInstanceOf(RoleRepositoryInterface::class, $rolesRepo);
        $modRole = $rolesRepo->save(new Role([RoleColumn::SLUG->value => 'moderator', RoleColumn::NAME_KEY->value => 'Moderator']));

        $userCreatePage = $this->get('/en/admin/users/create');
        self::assertSame(HttpStatus::OK->value, $userCreatePage->getStatusCode());
        $userCreateHtml = (string) $userCreatePage->getBody();
        self::assertStringContainsString('ui-select-shell', $userCreateHtml);
        self::assertStringContainsString('ui-check-switch', $userCreateHtml);

        $storeUserResp = $this->post('/en/admin/users/store', [
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
            'password' => 'StrongPass123!',
            'status' => UserStatus::ACTIVE->value,
            'locale' => Locale::EN->value,
            'roles' => ['moderator'],
        ]);
        self::assertSame(HttpStatus::OK->value, $storeUserResp->getStatusCode());

        $dupEmailResp = $this->post('/en/admin/users/store', [
            'name' => 'Grace Clone',
            'email' => 'grace@example.com',
            'password' => 'StrongPass123!',
            'status' => UserStatus::ACTIVE->value,
            'locale' => Locale::EN->value,
            'roles' => [],
        ]);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $dupEmailResp->getStatusCode());

        $usersRepo = $this->app->container()->get(UserRepositoryInterface::class);
        self::assertInstanceOf(UserRepositoryInterface::class, $usersRepo);
        $grace = $usersRepo->findByEmail('grace@example.com');
        self::assertInstanceOf(User::class, $grace);
        $graceId = (int) $grace->id();

        $editUserPage = $this->get('/en/admin/users/edit/' . $graceId);
        self::assertSame(HttpStatus::OK->value, $editUserPage->getStatusCode());
        self::assertStringContainsString('grace@example.com', (string) $editUserPage->getBody());

        $updateUserResp = $this->post('/en/admin/users/update', [
            'user_id' => $graceId,
            'name' => 'Admiral Grace Hopper',
            'email' => 'grace@example.com',
            'password' => '',
            'status' => UserStatus::BANNED->value,
            'locale' => Locale::TR->value,
            'roles' => ['admin', (string) $modRole->id()],
        ]);
        self::assertSame(HttpStatus::OK->value, $updateUserResp->getStatusCode());

        $reloadedGrace = $usersRepo->findWithRoles($graceId);
        self::assertInstanceOf(User::class, $reloadedGrace);
        $graceRoles = $reloadedGrace->relation(UserRelation::ROLES);
        self::assertInstanceOf(EntityCollection::class, $graceRoles);
        self::assertCount(2, $graceRoles);

        $selfStripRoleResp = $this->post('/en/admin/users/update', ['user_id' => (int) $superAdmin->id(), 'name' => 'Super Admin', 'email' => 'admin_crud@example.com', 'password' => '', 'status' => UserStatus::ACTIVE->value, 'locale' => Locale::EN->value, 'roles' => ['moderator']]);
        self::assertSame(HttpStatus::FORBIDDEN->value, $selfStripRoleResp->getStatusCode());
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->post('/en/admin/users/delete', ['user_id' => (int) $superAdmin->id()])->getStatusCode());
        self::assertSame(HttpStatus::OK->value, $this->post('/en/admin/users/delete', ['user_id' => $graceId])->getStatusCode());
        self::assertNull($usersRepo->findById($graceId));

        foreach (['install', 'attach', 'update'] as $op) {
            self::assertSame(HttpStatus::OK->value, $this->post('/en/admin/extensions/action', ['slug' => 'example', 'operation' => $op])->getStatusCode());
        }

        $authorizer = $this->app->container()->get(AuthorizerInterface::class);
        self::assertInstanceOf(AuthorizerInterface::class, $authorizer);
        self::assertTrue($authorizer->can((int) $superAdmin->id(), 'example.view'));
        self::assertTrue($authorizer->can((int) $superAdmin->id(), 'example.manage'));

        foreach (['detach', 'uninstall'] as $op) {
            self::assertSame(HttpStatus::OK->value, $this->post('/en/admin/extensions/action', ['slug' => 'example', 'operation' => $op])->getStatusCode());
        }
    }

    private function get(string $path): ResponseInterface
    {
        return $this->kernel->handle((new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $path)))->withCookieParams(['sid' => $this->session->id()]));
    }

    private function post(string $path, array $body): ResponseInterface
    {
        $request = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody($body);

        return $this->kernel->handle($request);
    }

    private function seedAdminWithAllCorePermissions(string $email): User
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
            UserColumn::NAME->value => 'Super Admin',
            UserColumn::EMAIL->value => $email,
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::EN,
        ]));

        $role = $roles->findBySlug('admin') ?? $roles->save(new Role([RoleColumn::SLUG->value => 'admin', RoleColumn::NAME_KEY->value => 'Admin']));
        foreach (PermissionKey::cases() as $case) {
            $perm = $perms->findByKey($case->value) ?? $perms->save(new Permission([PermissionColumn::KEY_NAME->value => $case->value, PermissionColumn::EXTENSION->value => null]));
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
        if ($cache instanceof CacheStoreInterface) {
            $sid = $this->session->id();
            $enSession = $cache->getScoped(CacheKey::SESSION, $sid);
            $cache->setContext('localhost', Locale::TR);
            if (is_array($enSession)) {
                $cache->setScoped(CacheKey::SESSION, $sid, $enSession);
            }
            $cache->setContext('localhost', Locale::EN);
        }
    }
}
