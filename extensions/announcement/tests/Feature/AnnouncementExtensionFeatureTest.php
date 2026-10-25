<?php

declare(strict_types=1);

namespace Extensions\Announcement\Tests\Feature;

use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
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
use Extensions\Announcement\Entities\Announcement;
use Extensions\Announcement\Enums\AnnouncementPermission;
use Extensions\Announcement\Seeders\AnnouncementDatabaseSeeder;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class AnnouncementExtensionFeatureTest extends TestCase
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

        foreach (['menu', 'pagebuilder', 'confession', 'announcement'] as $slug) {
            $this->manager->install($slug);
            $this->manager->attach($slug);
        }

        $confessionSeeder = $this->app->container()->get(ConfessionDatabaseSeeder::class);
        self::assertInstanceOf(ConfessionDatabaseSeeder::class, $confessionSeeder);
        $confessionSeeder->run();

        $announcementSeeder = $this->app->container()->get(AnnouncementDatabaseSeeder::class);
        self::assertInstanceOf(AnnouncementDatabaseSeeder::class, $announcementSeeder);
        $announcementSeeder->run();

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernel::class, $kernel);
        $this->httpKernel = $kernel;
    }

    protected function tearDown(): void
    {
        foreach (['announcement', 'confession', 'pagebuilder', 'menu'] as $slug) {
            try {
                $this->manager->detach($slug);
                $this->manager->uninstall($slug);
            } catch (\Throwable) {
            }
        }
    }

    public function test_announcement_banner_and_sidebar_card_render_on_home_and_submit_pages(): void
    {
        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $homeResp = $this->dispatchGet('/tr/itiraflar');
        self::assertSame(HttpStatus::OK->value, $homeResp->getStatusCode());
        $homeHtml = (string) $homeResp->getBody();
        self::assertStringContainsString('class="an-banner-stack"', $homeHtml);
        self::assertStringContainsString('class="cf-sidebar-card an-sidebar-card"', $homeHtml);
        self::assertStringContainsString('Anonimlik ve Kişisel Veri Güvenliği İlkeleri Güncellendi', $homeHtml);
        self::assertStringContainsString('Forum Anketleri ve Gelişmiş İtiraz Dilekçesi Yayında', $homeHtml);

        $submitResp = $this->dispatchGet('/tr/itiraf-et');
        self::assertSame(HttpStatus::OK->value, $submitResp->getStatusCode());
        $submitHtml = (string) $submitResp->getBody();
        self::assertStringContainsString('class="an-banner-stack"', $submitHtml);
        self::assertStringContainsString('Anonimlik ve Kişisel Veri Güvenliği İlkeleri Güncellendi', $submitHtml);
    }

    public function test_admin_can_create_update_scope_and_delete_announcements(): void
    {
        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $this->authenticateAdminWithAnnouncementPermissions();

        $adminPage = $this->dispatchGet('/tr/yonetim/duyurular');
        self::assertSame(HttpStatus::OK->value, $adminPage->getStatusCode());
        self::assertStringContainsString('Duyuru &amp; Pano Yönetimi', (string) $adminPage->getBody());

        $storeResp = $this->dispatchPost('/tr/yonetim/duyurular/olustur', [
            'title_tr' => 'Bahar Şenliği Başvuruları Başladı',
            'title_en' => 'Spring Festival Applications Are Open',
            'body_tr' => 'Kampüs kulüpleri ve öğrenci toplulukları için stant başvuruları 15 Mayıs tarihine kadar devam edecektir.',
            'body_en' => 'Booth applications for campus clubs and student societies remain open until May 15.',
            'badge_tr' => 'ETKİNLİK',
            'badge_en' => 'EVENT',
            'cta_label_tr' => 'Detaylar',
            'cta_label_en' => 'Details',
            'cta_url_tr' => '/tr/itiraf-et',
            'cta_url_en' => '/en/write-confession',
            'variant' => 'amber',
            'placement' => 'both',
            'page_scope' => 'submit',
            'status' => 'active',
            'is_pinned' => 1,
            'is_dismissible' => 1,
        ]);
        self::assertSame(HttpStatus::CREATED->value, $storeResp->getStatusCode());
        $storeJson = json_decode((string) $storeResp->getBody(), true);
        self::assertIsArray($storeJson);
        $storeData = $storeJson['data'] ?? null;
        self::assertIsArray($storeData);
        $newId = is_int($storeData['id'] ?? null) ? $storeData['id'] : 0;
        self::assertGreaterThan(0, $newId);

        $submitResp = $this->dispatchGet('/tr/itiraf-et');
        self::assertSame(HttpStatus::OK->value, $submitResp->getStatusCode());
        self::assertStringContainsString('Bahar Şenliği Başvuruları Başladı', (string) $submitResp->getBody());

        $homeResp = $this->dispatchGet('/tr/itiraflar');
        self::assertSame(HttpStatus::OK->value, $homeResp->getStatusCode());
        self::assertStringNotContainsString('Bahar Şenliği Başvuruları Başladı', (string) $homeResp->getBody());

        $updateResp = $this->dispatchPost('/tr/yonetim/duyurular/durum', [
            'announcement_id' => $newId,
            'status' => 'archived',
            'placement' => 'sidebar',
            'page_scope' => 'home',
            'variant' => 'emerald',
        ]);
        self::assertSame(HttpStatus::OK->value, $updateResp->getStatusCode());

        $deleteResp = $this->dispatchPost('/tr/yonetim/duyurular/sil', [
            'announcement_id' => $newId,
        ]);
        self::assertSame(HttpStatus::OK->value, $deleteResp->getStatusCode());
        self::assertNull(Announcement::query()->find($newId));
    }

    private function authenticateAdminWithAnnouncementPermissions(): void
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
            UserColumn::NAME->value => 'Announcement Admin',
            UserColumn::EMAIL->value => 'announcement-admin@example.com',
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::TR,
        ]));
        $role = $roles->save(new Role([
            RoleColumn::SLUG->value => 'announcement_admin_role',
            RoleColumn::NAME_KEY->value => 'Announcement Admin',
        ]));

        foreach ([AnnouncementPermission::VIEW->value, AnnouncementPermission::MANAGE->value] as $key) {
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

        return $this->httpKernel->dispatchRoute(new ServerRequest(
            method: HttpMethod::GET->value,
            uri: $uri,
            queryParams: $queryParams,
        ));
    }

    private function dispatchPost(string $path, array $body): ResponseInterface
    {
        return $this->httpKernel->dispatchRoute(new ServerRequest(
            method: HttpMethod::POST->value,
            uri: new Uri('http://localhost' . $path),
            parsedBody: $body,
            serverParams: ['REMOTE_ADDR' => '127.0.0.1'],
        ));
    }
}
