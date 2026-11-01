<?php

declare(strict_types=1);

namespace Extensions\Confession\Tests\Feature;

use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SessionInterface;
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
use App\Extensions\ThemeManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use Extensions\Confession\Entities\Appeal;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Enums\AppealStatus;
use Extensions\Confession\Enums\CommentStatus;
use Extensions\Confession\Enums\ConfessionPermission;
use Extensions\Confession\Enums\ConfessionStatus;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use Extensions\Confession\Services\SettingService;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class ConfessionAdminAndModerationFeatureTest extends TestCase
{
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

        $themes = $this->app->container()->get(ThemeManager::class);
        self::assertInstanceOf(ThemeManager::class, $themes);
        $themes->activate('default');

        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $this->manager = $manager;

        foreach (['menu', 'pagebuilder', 'confession'] as $ext) {
            $this->manager->install($ext);
            $this->manager->attach($ext);
        }

        $seeder = $this->app->container()->get(ConfessionDatabaseSeeder::class);
        self::assertInstanceOf(ConfessionDatabaseSeeder::class, $seeder);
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
    }

    protected function tearDown(): void
    {
        foreach (['confession', 'pagebuilder', 'menu'] as $ext) {
            try {
                $this->manager->detach($ext);
                $this->manager->uninstall($ext);
            } catch (\Throwable) {
            }
        }
    }

    public function test_admin_permissions_csrf_and_unknown_field_guards_are_enforced(): void
    {
        $unauthResp = $this->kernel->handle(new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost/en/admin/confessions')));
        self::assertSame(HttpStatus::UNAUTHORIZED->value, $unauthResp->getStatusCode());

        $viewer = $this->createUserWithPermissions('cf_viewer@example.com', [ConfessionPermission::VIEW->value]);
        $this->loginAs($viewer);

        $enView = $this->get('/en/admin/confessions?status=published');
        self::assertSame(HttpStatus::OK->value, $enView->getStatusCode());
        $enBody = (string) $enView->getBody();
        self::assertStringContainsString('data-module="ConfessionAdmin"', $enBody);
        self::assertStringContainsString('Confessions', $enBody);

        $trBody = (string) $this->get('/tr/yonetim/itiraflar?status=published')->getBody();
        self::assertStringContainsString('data-module="ConfessionAdmin"', $trBody);
        self::assertStringContainsString('İtiraflar', $trBody);

        $forbiddenMod = $this->post('/en/admin/confessions/status', ['id' => 1, 'status' => 'published']);
        self::assertSame(HttpStatus::FORBIDDEN->value, $forbiddenMod->getStatusCode());

        $moderator = $this->createUserWithPermissions('cf_mod@example.com', [
            ConfessionPermission::VIEW->value,
            ConfessionPermission::MODERATE->value,
        ]);
        $this->loginAs($moderator);

        $forbiddenSettings = $this->post('/en/admin/confessions/settings', [
            'key_name' => SettingService::KEY_REQUIRE_APPROVAL,
            'value_text' => '1',
        ]);
        self::assertSame(HttpStatus::FORBIDDEN->value, $forbiddenSettings->getStatusCode());

        $noCsrf = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost/en/admin/confessions/status')))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withParsedBody(['id' => 1, 'status' => 'published']);
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->kernel->handle($noCsrf)->getStatusCode());

        $unknownField = $this->post('/en/admin/confessions/status', ['id' => 1, 'status' => 'published', 'injected' => 'yes']);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $unknownField->getStatusCode());
    }

    public function test_moderation_workflow_for_confessions_comments_appeals_and_settings(): void
    {
        $admin = $this->createUserWithPermissions('cf_admin@example.com', [
            ConfessionPermission::VIEW->value,
            ConfessionPermission::MODERATE->value,
            ConfessionPermission::SETTINGS->value,
        ]);
        $this->loginAs($admin);

        $settingResp = $this->post('/en/admin/confessions/settings', [
            'key_name' => SettingService::KEY_REQUIRE_APPROVAL,
            'value_text' => '1',
            'group_key' => 'moderation',
        ]);
        self::assertSame(HttpStatus::OK->value, $settingResp->getStatusCode());

        $storeResp = $this->post('/en/confessions/submit', [
            'category_id' => 1,
            'author_role_id' => 1,
            'author_alias' => 'PendingAuthor',
            'title' => 'Queued Confession Title',
            'body' => 'This confession must start in pending status until a moderator approves it.',
            'tags' => 'exam',
        ]);
        self::assertSame(HttpStatus::CREATED->value, $storeResp->getStatusCode());
        $storeJson = json_decode((string) $storeResp->getBody(), true);
        self::assertIsArray($storeJson);
        $storeData = is_array($storeJson['data'] ?? null) ? $storeJson['data'] : [];
        self::assertSame(ConfessionStatus::PENDING->value, $storeData['status'] ?? null);
        $confessionId = is_numeric($storeData['id'] ?? null) ? (int) $storeData['id'] : 0;
        $slug = is_string($storeData['slug'] ?? null) ? $storeData['slug'] : '';

        self::assertSame(HttpStatus::NOT_FOUND->value, $this->get('/en/confession/' . $slug)->getStatusCode());

        $approveResp = $this->post('/en/admin/confessions/status', [
            'id' => $confessionId,
            'status' => ConfessionStatus::PUBLISHED->value,
        ]);
        self::assertSame(HttpStatus::OK->value, $approveResp->getStatusCode());
        self::assertSame(HttpStatus::OK->value, $this->get('/en/confession/' . $slug)->getStatusCode());

        $commentResp = $this->post('/en/confessions/' . $confessionId . '/comments', [
            'author_alias' => 'PendingCommenter',
            'body' => 'This comment starts pending.',
        ]);
        self::assertSame(HttpStatus::CREATED->value, $commentResp->getStatusCode());
        $commentJson = json_decode((string) $commentResp->getBody(), true);
        self::assertIsArray($commentJson);
        $commentData = is_array($commentJson['data'] ?? null) ? $commentJson['data'] : [];
        self::assertSame(CommentStatus::PENDING->value, $commentData['status'] ?? null);
        $commentId = is_numeric($commentData['id'] ?? null) ? (int) $commentData['id'] : 0;

        $modCommentResp = $this->post('/en/admin/confessions/comments/status', [
            'id' => $commentId,
            'status' => CommentStatus::PUBLISHED->value,
        ]);
        self::assertSame(HttpStatus::OK->value, $modCommentResp->getStatusCode());

        $reloadedConfession = Confession::query()->find($confessionId);
        self::assertInstanceOf(Confession::class, $reloadedConfession);
        self::assertSame(1, $reloadedConfession->commentCount());

        $appealCreateResp = $this->post('/en/appeal-removal/submit', [
            'confession_ref' => '#8492',
            'reason' => 'personal_data',
            'applicant_type' => 'affected_person',
            'contact_email' => 'appeal@example.com',
            'details' => 'Please remove this confession due to personal data disclosure.',
            'consent_given' => 1,
        ]);
        self::assertSame(HttpStatus::CREATED->value, $appealCreateResp->getStatusCode());
        $firstAppeal = Appeal::query()->first();
        self::assertInstanceOf(Appeal::class, $firstAppeal);
        $appealId = $firstAppeal->id() ?? 0;

        $modAppealResp = $this->post('/en/admin/confessions/appeals/status', [
            'id' => $appealId,
            'status' => AppealStatus::RESOLVED->value,
        ]);
        self::assertSame(HttpStatus::OK->value, $modAppealResp->getStatusCode());

        $lookupResp = $this->post('/en/appeal-removal/status', ['tracking_code' => $firstAppeal->trackingCode()]);
        self::assertSame(HttpStatus::OK->value, $lookupResp->getStatusCode());
        $lookupJson = json_decode((string) $lookupResp->getBody(), true);
        self::assertIsArray($lookupJson);
        $lookupData = is_array($lookupJson['data'] ?? null) ? $lookupJson['data'] : [];
        self::assertSame(AppealStatus::RESOLVED->value, $lookupData['status'] ?? null);

        $auditCount = AuditLog::query()->where('event', SecurityEvent::EXTENSION_ACTION->value)->count();
        self::assertGreaterThanOrEqual(4, $auditCount);
    }

    private function get(string $path): ResponseInterface
    {
        $req = (new ServerRequest(HttpMethod::GET->value, new Uri('http://localhost' . $path)))->withCookieParams(['sid' => $this->session->id()]);

        return $this->kernel->handle($req);
    }

    private function post(string $path, array $body): ResponseInterface
    {
        $req = (new ServerRequest(HttpMethod::POST->value, new Uri('http://localhost' . $path)))
            ->withCookieParams(['sid' => $this->session->id()])
            ->withHeader('X-CSRF-Token', $this->csrf->token())
            ->withParsedBody($body);

        return $this->kernel->handle($req);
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

        $user = $users->save(new User([UserColumn::NAME->value => 'Moderator', UserColumn::EMAIL->value => $email, UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'), UserColumn::STATUS->value => UserStatus::ACTIVE, UserColumn::LOCALE->value => Locale::EN]));
        $role = $roles->save(new Role([RoleColumn::SLUG->value => 'role_' . md5($email), RoleColumn::NAME_KEY->value => 'Role']));

        foreach ($permissionKeys as $key) {
            $perm = is_string($key) ? $perms->findByKey($key) : null;
            if ($perm?->id() !== null && $role->id() !== null) {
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
