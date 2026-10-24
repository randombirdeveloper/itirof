<?php

declare(strict_types=1);

namespace Extensions\Menu\Tests\Feature;

use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\AuditLog;
use App\Entities\BaseEntity;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\RoleColumn;
use App\Enums\SecurityEvent;
use App\Enums\SessionKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Extensions\ExtensionManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use Extensions\Menu\Enums\MenuMoveDirection;
use Extensions\Menu\Enums\MenuPermission;
use Extensions\Menu\Enums\MenuTargetType;
use Extensions\Menu\MenuProvider;
use Extensions\Menu\Services\MenuRenderer;
use PHPUnit\Framework\TestCase;

final class MenuAdminFeatureTest extends TestCase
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

        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $manager->install('menu');
        $manager->attach('menu');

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

    public function test_unauthenticated_and_unauthorized_requests_are_rejected_and_csrf_is_enforced(): void
    {
        $unauthResp = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/menus')));
        self::assertSame(HttpStatus::UNAUTHORIZED->value, $unauthResp->getStatusCode());

        $viewer = $this->createUserWithPermissions('viewer@example.com', [MenuPermission::VIEW->value]);
        $this->loginAs($viewer);

        $viewResp = $this->get('/en/admin/menus');
        self::assertSame(HttpStatus::OK->value, $viewResp->getStatusCode());

        $forbiddenResp = $this->post('/en/admin/menus/store', ['slug' => 'forbidden-nav']);
        self::assertSame(HttpStatus::FORBIDDEN->value, $forbiddenResp->getStatusCode());

        $managerUser = $this->createUserWithPermissions('manager@example.com', [
            MenuPermission::VIEW->value,
            MenuPermission::MANAGE->value,
        ]);
        $this->loginAs($managerUser);

        $noCsrfPost = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/menus/store')))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withParsedBody(['slug' => 'no-csrf']);
        $noCsrfResp = $this->kernel->handle($noCsrfPost);
        self::assertSame(HttpStatus::FORBIDDEN->value, $noCsrfResp->getStatusCode());

        $unknownFieldResp = $this->post('/en/admin/menus/store', ['slug' => 'valid-slug', 'injected' => '1']);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $unknownFieldResp->getStatusCode());
    }

    public function test_admin_builds_menu_reorders_with_form_controls_renders_and_detach_cleans_up(): void
    {
        $admin = $this->createUserWithPermissions('admin@example.com', [
            MenuPermission::VIEW->value,
            MenuPermission::MANAGE->value,
        ]);
        $this->loginAs($admin);

        $createResp = $this->post('/en/admin/menus/store', ['slug' => 'footer-nav']);
        self::assertSame(HttpStatus::CREATED->value, $createResp->getStatusCode());
        $createdData = json_decode((string) $createResp->getBody(), true);
        self::assertIsArray($createdData);
        $menuId = is_numeric($createdData['menu_id'] ?? null) ? (int) $createdData['menu_id'] : 0;
        self::assertGreaterThan(0, $menuId);

        $item1Resp = $this->post('/en/admin/menus/' . $menuId . '/items', [
            'target_type' => MenuTargetType::PATH->value,
            'target_value' => '/first',
            'labels' => [Locale::EN->value => 'First', Locale::TR->value => 'Birinci'],
        ]);
        self::assertSame(HttpStatus::CREATED->value, $item1Resp->getStatusCode());
        $item1Data = json_decode((string) $item1Resp->getBody(), true);
        self::assertIsArray($item1Data);
        $item1Id = is_numeric($item1Data['item_id'] ?? null) ? (int) $item1Data['item_id'] : 0;

        $item2Resp = $this->post('/en/admin/menus/' . $menuId . '/items', [
            'target_type' => MenuTargetType::PATH->value,
            'target_value' => '/second',
            'labels' => [Locale::EN->value => 'Second', Locale::TR->value => 'Ikinci'],
        ]);
        self::assertSame(HttpStatus::CREATED->value, $item2Resp->getStatusCode());
        $item2Data = json_decode((string) $item2Resp->getBody(), true);
        self::assertIsArray($item2Data);
        $item2Id = is_numeric($item2Data['item_id'] ?? null) ? (int) $item2Data['item_id'] : 0;

        $moveInResp = $this->post('/en/admin/menus/' . $menuId . '/items/' . $item2Id . '/move', [
            'direction' => MenuMoveDirection::IN->value,
        ]);
        self::assertSame(HttpStatus::OK->value, $moveInResp->getStatusCode());

        $editResp = $this->get('/en/admin/menus/' . $menuId);
        self::assertSame(HttpStatus::OK->value, $editResp->getStatusCode());
        self::assertStringContainsString('footer-nav', (string) $editResp->getBody());

        $renderer = $this->app->container()->get(MenuRenderer::class);
        self::assertInstanceOf(MenuRenderer::class, $renderer);
        $rendered = $renderer->render('footer-nav');
        self::assertStringContainsString('menu-level-2', $rendered);
        self::assertStringContainsString('href="/first"', $rendered);
        self::assertStringContainsString('href="/second"', $rendered);

        $auditCount = AuditLog::query()->where('event', SecurityEvent::EXTENSION_ACTION->value)->count();
        self::assertGreaterThanOrEqual(4, $auditCount);

        $extManager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $extManager);
        $extManager->detach('menu');

        $registry = $this->app->container()->get(ThemeComponentRegistryInterface::class);
        self::assertInstanceOf(ThemeComponentRegistryInterface::class, $registry);
        self::assertNull($registry->find(MenuProvider::COMPONENT_NAME));

        $router = $this->app->container()->get(RouterInterface::class);
        self::assertInstanceOf(RouterInterface::class, $router);
        foreach ($router->routes() as $route) {
            if ($route instanceof \App\Http\Routing\RouteDefinition) {
                self::assertNotSame(MenuProvider::EXTENSION_NAMESPACE, $route->extensionNamespace);
            }
        }

        self::assertGreaterThan(0, $item1Id);
    }

    private function get(string $path): \Psr\Http\Message\ResponseInterface
    {
        $request = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(['sid' => $this->session->id()]);

        return $this->kernel->handle($request);
    }

    private function post(string $path, array $body): \Psr\Http\Message\ResponseInterface
    {
        $request = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody($body);

        return $this->kernel->handle($request);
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
            UserColumn::NAME->value => 'Tester',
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
            $perm = $perms->findByKey($key);
            if ($perm !== null && $perm->id() !== null && $role->id() !== null) {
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
        $this->session->start();
        $this->session->set(SessionKey::USER_ID, $user->id());
        $this->session->set(SessionKey::LAST_ACTIVE_AT, time());
        $this->session->set(SessionKey::CREATED_AT, time());
    }
}
