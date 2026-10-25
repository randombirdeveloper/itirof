<?php

declare(strict_types=1);

namespace Extensions\Report\Tests\Feature;

use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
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
use App\Extensions\ThemeManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use App\Kernel\HttpKernel;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use Extensions\Report\Enums\ReportPermission;
use Extensions\Report\Repositories\ReportCaseRepository;
use Extensions\Report\Repositories\ReportCategoryRepository;
use Extensions\Report\Seeders\ReportDatabaseSeeder;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class ReportExtensionFeatureTest extends TestCase
{
    private Application $app;
    private ConnectionManager $connection;
    private ExtensionManager $manager;
    private HttpKernel $httpKernel;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        $this->connection = $conn;
        BaseEntity::setConnection($this->connection);

        $runner = $this->app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $coreMigrations = FileConfig::resolve(FileConfig::MIGRATIONS);
        if ($this->connection->driver() !== 'sqlite') {
            $runner->rollback($coreMigrations);
        }
        $runner->migrate($coreMigrations);

        $themes = $this->app->container()->get(ThemeManager::class);
        self::assertInstanceOf(ThemeManager::class, $themes);
        $themes->activate('default');
        $themes->activateAdmin('admin-default');

        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $this->manager = $manager;

        foreach (['menu', 'pagebuilder', 'confession', 'report'] as $slug) {
            $this->manager->install($slug);
            $this->manager->attach($slug);
        }

        $confessionSeeder = $this->app->container()->get(ConfessionDatabaseSeeder::class);
        self::assertInstanceOf(ConfessionDatabaseSeeder::class, $confessionSeeder);
        $confessionSeeder->run();

        $rpSeeder = $this->app->container()->get(ReportDatabaseSeeder::class);
        self::assertInstanceOf(ReportDatabaseSeeder::class, $rpSeeder);
        $rpSeeder->run();

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernel::class, $kernel);
        $this->httpKernel = $kernel;
    }

    protected function tearDown(): void
    {
        foreach (['report', 'confession', 'pagebuilder', 'menu'] as $slug) {
            try {
                $this->manager->detach($slug);
                $this->manager->uninstall($slug);
            } catch (\Throwable) {
            }
        }
    }

    public function test_public_report_submission_deduplication_and_auto_hide_threshold(): void
    {
        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $homeResp = $this->dispatchGet('/tr/itiraflar');
        self::assertSame(HttpStatus::OK->value, $homeResp->getStatusCode());
        $homeHtml = (string) $homeResp->getBody();
        self::assertStringContainsString('data-report-trigger="1"', $homeHtml);
        self::assertStringContainsString('data-module="ReportDialog"', $homeHtml);

        $catRepo = $this->app->container()->get(ReportCategoryRepository::class);
        self::assertInstanceOf(ReportCategoryRepository::class, $catRepo);
        $harassment = $catRepo->findBySlug('harassment-insult-or-bullying');
        self::assertNotNull($harassment);
        $catId = (int) ($harassment->id() ?? 0);
        self::assertGreaterThan(0, $catId);

        $resp1 = $this->dispatchPost('/tr/islem/bildir', [
            'target_type' => 'confession',
            'target_id' => 1,
            'category_id' => $catId,
            'details' => 'Kişisel hakaret içeriyor.',
        ], '10.0.0.1');
        self::assertSame(HttpStatus::CREATED->value, $resp1->getStatusCode());

        $dupResp = $this->dispatchPost('/tr/islem/bildir', [
            'target_type' => 'confession',
            'target_id' => 1,
            'category_id' => $catId,
            'details' => 'Tekrar bildirim.',
        ], '10.0.0.1');
        self::assertSame(HttpStatus::OK->value, $dupResp->getStatusCode());
        $dupJson = json_decode((string) $dupResp->getBody(), true);
        self::assertIsArray($dupJson);
        $dupData = is_array($dupJson['data'] ?? null) ? $dupJson['data'] : [];
        self::assertTrue((bool) ($dupData['duplicate'] ?? false));
        self::assertSame(1, $dupData['report_count'] ?? 0);

        $this->dispatchPost('/tr/islem/bildir', [
            'target_type' => 'confession',
            'target_id' => 1,
            'category_id' => $catId,
            'details' => 'İkinci tekil kullanıcı bildirimi.',
        ], '10.0.0.2');

        $resp3 = $this->dispatchPost('/tr/islem/bildir', [
            'target_type' => 'confession',
            'target_id' => 1,
            'category_id' => $catId,
            'details' => 'Üçüncü tekil kullanıcı bildirimi eşiği tetikler.',
        ], '10.0.0.3');
        self::assertSame(HttpStatus::CREATED->value, $resp3->getStatusCode());
        $json3 = json_decode((string) $resp3->getBody(), true);
        self::assertIsArray($json3);
        $data3 = is_array($json3['data'] ?? null) ? $json3['data'] : [];
        self::assertSame(3, $data3['report_count'] ?? 0);
        self::assertTrue((bool) ($data3['auto_hidden'] ?? false));

        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);
        $resolved = $hooks->filter('report.target.resolve', null, [
            'target_type' => 'confession',
            'target_id' => 1,
            'locale' => 'tr',
        ]);
        self::assertIsArray($resolved);
        self::assertSame('pending', $resolved['status'] ?? '');
    }

    public function test_admin_can_resolve_report_cases_and_manage_categories(): void
    {
        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $catRepo = $this->app->container()->get(ReportCategoryRepository::class);
        self::assertInstanceOf(ReportCategoryRepository::class, $catRepo);
        $spam = $catRepo->findBySlug('spam-advertising-or-scam');
        self::assertNotNull($spam);
        $spamId = (int) ($spam->id() ?? 0);

        $this->dispatchPost('/tr/islem/bildir', [
            'target_type' => 'confession',
            'target_id' => 2,
            'category_id' => $spamId,
            'details' => 'Reklam içeriyor.',
        ], '10.0.0.10');

        $this->authenticateAdmin();

        $adminPage = $this->dispatchGet('/tr/yonetim/raporlar');
        self::assertSame(HttpStatus::OK->value, $adminPage->getStatusCode());
        self::assertStringContainsString('İçerik Raporları ve İhbar Kutusu', (string) $adminPage->getBody());

        $caseRepo = $this->app->container()->get(ReportCaseRepository::class);
        self::assertInstanceOf(ReportCaseRepository::class, $caseRepo);
        $case = $caseRepo->findByTarget('confession', 2);
        self::assertNotNull($case);
        $caseId = (int) ($case->id() ?? 0);

        $resolveResp = $this->dispatchPost('/tr/yonetim/raporlar/cozumle', [
            'case_id' => $caseId,
            'resolution_action' => 'remove_target',
            'resolution_note' => 'İçerik kaldırıldı.',
        ]);
        self::assertSame(HttpStatus::OK->value, $resolveResp->getStatusCode());

        $storeCatResp = $this->dispatchPost('/tr/yonetim/raporlar/kategoriler', [
            'name_tr' => 'Telif İhlali',
            'name_en' => 'Copyright Violation',
            'description_tr' => 'İzinsiz içerik paylaşımı.',
            'description_en' => 'Unauthorized content sharing.',
            'severity' => 3,
            'sort_order' => 60,
        ]);
        self::assertSame(HttpStatus::CREATED->value, $storeCatResp->getStatusCode());
        $catJson = json_decode((string) $storeCatResp->getBody(), true);
        self::assertIsArray($catJson);
        $catData = is_array($catJson['data'] ?? null) ? $catJson['data'] : [];
        $newCatId = is_int($catData['id'] ?? null) ? $catData['id'] : 0;
        self::assertGreaterThan(0, $newCatId);

        $toggleResp = $this->dispatchPost('/tr/yonetim/raporlar/kategoriler/durum', [
            'category_id' => $newCatId,
        ]);
        self::assertSame(HttpStatus::OK->value, $toggleResp->getStatusCode());

        $deleteResp = $this->dispatchPost('/tr/yonetim/raporlar/kategoriler/sil', [
            'category_id' => $newCatId,
        ]);
        self::assertSame(HttpStatus::OK->value, $deleteResp->getStatusCode());
    }

    private function authenticateAdmin(): void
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
            UserColumn::NAME->value => 'Report Admin',
            UserColumn::EMAIL->value => 'report-admin@example.com',
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::TR,
        ]));
        $role = $roles->save(new Role([
            RoleColumn::SLUG->value => 'report_admin_role',
            RoleColumn::NAME_KEY->value => 'Report Admin',
        ]));

        foreach ([ReportPermission::VIEW->value, ReportPermission::MODERATE->value, ReportPermission::SETTINGS->value] as $key) {
            $perm = $perms->findByKey($key);
            if ($perm !== null && $perm->id() !== null && $role->id() !== null) {
                $roles->grantPermission($role->id(), $perm->id());
            }
        }
        if ($user->id() !== null && $role->id() !== null) {
            $users->assignRole($user->id(), $role->id());
        }

        $session = $this->app->container()->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $session->start();
        $session->set(SessionKey::USER_ID, $user->id());
    }

    private function dispatchGet(string $path): ResponseInterface
    {
        $uri = new Uri('http://localhost' . $path);
        $queryParams = [];
        parse_str($uri->getQuery(), $queryParams);

        return $this->httpKernel->dispatchRoute(new ServerRequest(HttpMethod::GET->value, $uri, queryParams: $queryParams));
    }

    private function dispatchPost(string $path, array $body, string $ip = '127.0.0.1'): ResponseInterface
    {
        return $this->httpKernel->dispatchRoute(new ServerRequest(
            HttpMethod::POST->value,
            new Uri('http://localhost' . $path),
            parsedBody: $body,
            serverParams: ['REMOTE_ADDR' => $ip],
        ));
    }
}
