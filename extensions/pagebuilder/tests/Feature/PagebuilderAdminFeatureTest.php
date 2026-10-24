<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Tests\Feature;

use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\HookName;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\RoleColumn;
use App\Enums\SessionKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Extensions\ExtensionManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Http\Routing\RouteDefinition;
use App\Kernel\Application;
use Extensions\Pagebuilder\Enums\PagebuilderPermission;
use Extensions\Pagebuilder\PagebuilderProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class PagebuilderAdminFeatureTest extends TestCase
{
    private Application $app;
    private ConnectionManager $connection;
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
        $this->connection = $conn;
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
        $this->manager = $manager;
        $this->manager->install('menu');
        $this->manager->attach('menu');
        $this->manager->install('pagebuilder');
        $this->manager->attach('pagebuilder');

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
        $registry = $this->app->container()->get(ThemeComponentRegistryInterface::class);
        if ($registry instanceof ThemeComponentRegistryInterface && $registry->find('section') !== null) {
            $this->manager->detach('pagebuilder');
        }
        $this->manager->uninstall('pagebuilder');
        $this->manager->detach('menu');
        $this->manager->uninstall('menu');
    }

    public function test_permission_matrix_csrf_unknown_field_and_stale_version_rejections(): void
    {
        $unauthResp = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/pagebuilder')));
        self::assertSame(HttpStatus::UNAUTHORIZED->value, $unauthResp->getStatusCode());

        $viewer = $this->createUserWithPermissions('pb_viewer@example.com', [PagebuilderPermission::VIEW->value]);
        $this->loginAs($viewer);

        self::assertSame(HttpStatus::OK->value, $this->get('/en/admin/pagebuilder')->getStatusCode());
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->post('/en/admin/pagebuilder/store', ['slot' => 'home.main'])->getStatusCode());

        $editor = $this->createUserWithPermissions('pb_editor@example.com', [
            PagebuilderPermission::VIEW->value,
            PagebuilderPermission::EDIT->value,
        ]);
        $this->loginAs($editor);

        $noCsrfReq = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/pagebuilder/store')))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withParsedBody(['slot' => 'home.main']);
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->kernel->handle($noCsrfReq)->getStatusCode());

        $unknownFieldResp = $this->post('/en/admin/pagebuilder/store', ['slot' => 'home.main', 'extra_field' => 'bad']);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $unknownFieldResp->getStatusCode());

        $storeResp = $this->post('/en/admin/pagebuilder/store', ['slot' => 'home.main']);
        self::assertSame(HttpStatus::CREATED->value, $storeResp->getStatusCode());
        $storeData = json_decode((string) $storeResp->getBody(), true);
        self::assertIsArray($storeData);
        $layoutId = is_numeric($storeData['layout_id'] ?? null) ? (int) $storeData['layout_id'] : 0;
        self::assertGreaterThan(0, $layoutId);

        $forbiddenPublish = $this->post('/en/admin/pagebuilder/' . $layoutId . '/publish', ['note' => 'Try publish']);
        self::assertSame(HttpStatus::FORBIDDEN->value, $forbiddenPublish->getStatusCode());

        $addResp = $this->post('/en/admin/pagebuilder/' . $layoutId . '/nodes', ['version' => 1, 'type' => 'section', 'props' => ['tag' => 'section']]);
        self::assertSame(HttpStatus::CREATED->value, $addResp->getStatusCode());

        $staleResp = $this->post('/en/admin/pagebuilder/' . $layoutId . '/nodes', ['version' => 1, 'type' => 'section', 'props' => ['tag' => 'div']]);
        self::assertSame(HttpStatus::CONFLICT->value, $staleResp->getStatusCode());
    }

    public function test_full_form_workflow_preview_isolation_missing_banner_and_editor_query_budget(): void
    {
        $admin = $this->createUserWithPermissions('pb_admin@example.com', [
            PagebuilderPermission::VIEW->value,
            PagebuilderPermission::EDIT->value,
            PagebuilderPermission::PUBLISH->value,
        ]);
        $this->loginAs($admin);

        $storeData = json_decode((string) $this->post('/en/admin/pagebuilder/store', ['slot' => 'landing.top'])->getBody(), true);
        self::assertIsArray($storeData);
        $layoutId = is_numeric($storeData['layout_id'] ?? null) ? (int) $storeData['layout_id'] : 0;

        $secData = json_decode((string) $this->post('/en/admin/pagebuilder/' . $layoutId . '/nodes', [
            'version' => 1,
            'type' => 'section',
            'props' => ['tag' => 'section'],
        ])->getBody(), true);
        self::assertIsArray($secData);
        $secId = is_string($secData['node_id'] ?? null) ? $secData['node_id'] : '';

        $headData = json_decode((string) $this->post('/en/admin/pagebuilder/' . $layoutId . '/nodes', [
            'version' => 2,
            'type' => 'heading',
            'parent' => $secId,
            'index' => 0,
            'props' => ['text' => ['en' => 'Draft Heading', 'tr' => 'Taslak Baslik'], 'level' => 'h1'],
        ])->getBody(), true);
        self::assertIsArray($headData);
        $headId = is_string($headData['node_id'] ?? null) ? $headData['node_id'] : '';

        $updResp = $this->post('/en/admin/pagebuilder/' . $layoutId . '/nodes/' . $headId . '/update', [
            'version' => 3,
            'props' => ['text' => ['en' => 'Updated Heading', 'tr' => 'Guncel Baslik'], 'level' => 'h2'],
        ]);
        self::assertSame(HttpStatus::OK->value, $updResp->getStatusCode());

        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);
        self::assertSame('', $hooks->render(HookName::LAYOUT_SLOT, ['slot' => 'landing.top']));

        $previewResp = $this->get('/en/admin/pagebuilder/' . $layoutId . '/preview');
        self::assertSame(HttpStatus::OK->value, $previewResp->getStatusCode());
        self::assertStringContainsString('Updated Heading', (string) $previewResp->getBody());

        $pubResp = $this->post('/en/admin/pagebuilder/' . $layoutId . '/publish', ['note' => 'V1 Live']);
        self::assertSame(HttpStatus::OK->value, $pubResp->getStatusCode());
        $pubData = json_decode((string) $pubResp->getBody(), true);
        self::assertIsArray($pubData);
        $pubVerId = is_numeric($pubData['published_version_id'] ?? null) ? (int) $pubData['published_version_id'] : 0;
        $verAfterPub = is_numeric($pubData['version'] ?? null) ? (int) $pubData['version'] : 0;

        self::assertStringContainsString('Updated Heading', $hooks->render(HookName::LAYOUT_SLOT, ['slot' => 'landing.top']));
        self::assertSame(HttpStatus::OK->value, $this->post('/en/admin/pagebuilder/' . $layoutId . '/nodes/' . $headId . '/delete', ['version' => $verAfterPub])->getStatusCode());
        self::assertSame(HttpStatus::OK->value, $this->post('/en/admin/pagebuilder/' . $layoutId . '/rollback', ['version_id' => $pubVerId])->getStatusCode());

        $this->connection->resetQueryCount();
        $editorResp = $this->get('/en/admin/pagebuilder/' . $layoutId);
        $editorQueries = $this->connection->queryCount();
        self::assertSame(HttpStatus::OK->value, $editorResp->getStatusCode());
        self::assertLessThanOrEqual(4, $editorQueries);
        $editorHtml = (string) $editorResp->getBody();
        self::assertStringContainsString('Updated Heading', $editorHtml);
        self::assertStringContainsString('data-locale-tab="en"', $editorHtml);
        self::assertStringContainsString('data-locale-tab="tr"', $editorHtml);
        self::assertStringContainsString('data-palette-component="heading"', $editorHtml);

        $this->manager->detach('pagebuilder');
        $router = $this->app->container()->get(RouterInterface::class);
        self::assertInstanceOf(RouterInterface::class, $router);
        foreach ($router->routes() as $route) {
            if ($route instanceof RouteDefinition) {
                self::assertNotSame(PagebuilderProvider::EXTENSION_NAMESPACE, $route->extensionNamespace);
            }
        }
    }

    private function get(string $path): ResponseInterface
    {
        $request = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(['sid' => $this->session->id()]);

        return $this->kernel->handle($request);
    }

    private function post(string $path, array $body): ResponseInterface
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
            UserColumn::NAME->value => 'PB Tester',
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
