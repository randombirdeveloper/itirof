<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Tests\Feature;

use App\Config\FileConfig;
use App\Console\Commands\AssetsPublishCommand;
use App\Contracts\AssetLoaderInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SessionInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Entities\Role;
use App\Entities\User;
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
use App\Kernel\Application;
use Extensions\Pagebuilder\Enums\PagebuilderPermission;
use Extensions\Pagebuilder\Services\LayoutService;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class PagebuilderDndFeatureTest extends TestCase
{
    private const string SORTABLE_SRI = 'sha384-HZZ/fukV+9G8gwTNjN7zQDG0Sp7MsZy5DDN6VfY3Be7V9dvQpEpR2jF2HlyFUUjU';

    private Application $app;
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
        $this->removeDirectory(FileConfig::resolve(FileConfig::PUBLIC_ASSETS_DIST));
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }

    public function test_extension_assets_publish_and_resolve_with_sri_and_clean_up_on_detach(): void
    {
        $publishCmd = $this->app->container()->get(AssetsPublishCommand::class);
        self::assertInstanceOf(AssetsPublishCommand::class, $publishCmd);
        $publishCmd->execute();

        $publicDist = FileConfig::resolve(FileConfig::PUBLIC_ASSETS_DIST);
        self::assertFileExists($publicDist . '/vendor/sortable.min.js');
        self::assertFileExists($publicDist . '/vendor/LICENSE.md');
        self::assertFileExists($publicDist . '/modules/LayoutDnd.js');

        $assets = $this->app->container()->get(AssetLoaderInterface::class);
        self::assertInstanceOf(AssetLoaderInterface::class, $assets);
        self::assertSame(self::SORTABLE_SRI, $assets->computeSri('vendor/sortable.min.js'));

        $dndSri = $assets->computeSri('modules/LayoutDnd.js');
        self::assertIsString($dndSri);
        self::assertStringStartsWith('sha384-', $dndSri);

        $rendered = $assets->renderScripts();
        self::assertStringContainsString('/assets/dist/vendor/sortable.min.js', $rendered);
        self::assertStringContainsString(self::SORTABLE_SRI, $rendered);
        self::assertStringContainsString('/assets/dist/modules/LayoutDnd.js', $rendered);
        self::assertStringContainsString($dndSri, $rendered);

        $this->manager->detach('pagebuilder');
        $renderedAfterDetach = $assets->renderScripts();
        self::assertStringNotContainsString('sortable.min.js', $renderedAfterDetach);
        self::assertStringNotContainsString('LayoutDnd.js', $renderedAfterDetach);
    }

    public function test_dnd_move_endpoint_reorders_reparents_and_rejects_stale_version_with_409(): void
    {
        $editor = $this->createEditorUser('pb_dnd@example.com');
        $this->loginAs($editor);

        $storeData = json_decode((string) $this->post('/en/admin/pagebuilder/store', ['slot' => 'dnd.slot'])->getBody(), true);
        self::assertIsArray($storeData);
        $layoutId = is_numeric($storeData['layout_id'] ?? null) ? (int) $storeData['layout_id'] : 0;

        $secAData = json_decode((string) $this->post('/en/admin/pagebuilder/' . $layoutId . '/nodes', [
            'version' => 1,
            'type' => 'section',
            'props' => ['tag' => 'section'],
        ])->getBody(), true);
        self::assertIsArray($secAData);
        $secAId = is_string($secAData['node_id'] ?? null) ? $secAData['node_id'] : '';

        $secBData = json_decode((string) $this->post('/en/admin/pagebuilder/' . $layoutId . '/nodes', [
            'version' => 2,
            'type' => 'section',
            'props' => ['tag' => 'div'],
        ])->getBody(), true);
        self::assertIsArray($secBData);
        $secBId = is_string($secBData['node_id'] ?? null) ? $secBData['node_id'] : '';

        $editorHtml = (string) $this->get('/en/admin/pagebuilder/' . $layoutId)->getBody();
        self::assertStringContainsString('data-module="LayoutDnd"', $editorHtml);
        self::assertStringContainsString('data-csrf-selector="meta[name=\'csrf-token\']"', $editorHtml);
        self::assertStringContainsString('aria-live="polite"', $editorHtml);

        $moveResp = $this->post('/en/admin/pagebuilder/' . $layoutId . '/nodes/move', [
            'version' => 3,
            'node' => $secBId,
            'parent' => $secAId,
            'index' => 0,
        ]);
        self::assertSame(HttpStatus::OK->value, $moveResp->getStatusCode());
        $moveData = json_decode((string) $moveResp->getBody(), true);
        self::assertIsArray($moveData);
        self::assertSame(4, $moveData['version'] ?? null);

        $staleMoveResp = $this->post('/en/admin/pagebuilder/' . $layoutId . '/nodes/move', [
            'version' => 3,
            'node' => $secBId,
            'parent' => null,
            'index' => 0,
        ]);
        self::assertSame(HttpStatus::CONFLICT->value, $staleMoveResp->getStatusCode());

        $layoutSvc = $this->app->container()->get(LayoutService::class);
        self::assertInstanceOf(LayoutService::class, $layoutSvc);
        $tree = $layoutSvc->decodeDraftTree($layoutSvc->requireLayout($layoutId));
        self::assertCount(1, $tree);
        $first = $tree[0] ?? null;
        self::assertIsArray($first);
        self::assertSame($secAId, $first['id'] ?? null);
        $children = $first['children'] ?? null;
        self::assertIsArray($children);
        $child0 = $children[0] ?? null;
        self::assertIsArray($child0);
        self::assertSame($secBId, $child0['id'] ?? null);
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

    private function createEditorUser(string $email): User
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
            UserColumn::NAME->value => 'PB DnD Tester',
            UserColumn::EMAIL->value => $email,
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::EN,
        ]));

        $role = $roles->save(new Role([
            RoleColumn::SLUG->value => 'role_' . md5($email),
            RoleColumn::NAME_KEY->value => 'Role',
        ]));

        foreach ([PagebuilderPermission::VIEW->value, PagebuilderPermission::EDIT->value] as $key) {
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
