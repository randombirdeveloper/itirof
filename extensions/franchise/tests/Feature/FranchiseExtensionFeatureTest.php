<?php

declare(strict_types=1);

namespace Extensions\Franchise\Tests\Feature;

use App\Config\ConfigRepository;
use App\Contracts\AdminNavigationRegistryInterface;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SessionInterface;
use App\Contracts\SiteContextInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\MigrationRunner;
use App\Database\SchemaBuilder;
use App\Entities\Permission;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\ConfigKey;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\PermissionColumn;
use App\Enums\PermissionKey;
use App\Enums\RoleColumn;
use App\Enums\SessionKey;
use App\Enums\UserColumn;
use App\Enums\UserStatus;
use App\Extensions\AdminNavItem;
use App\Extensions\ExtensionManager;
use App\Extensions\ThemeManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use App\Repositories\RolePermissionRepository;
use App\Repositories\UserRoleRepository;
use Extensions\Confession\Enums\ConfessionTable;
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use Extensions\Franchise\Enums\FranchiseNetworkMode;
use Extensions\Franchise\Enums\FranchiseSiteStatus;
use Extensions\Franchise\Repositories\FranchiseSiteRepository;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class FranchiseExtensionFeatureTest extends TestCase
{
    private Application $app;
    private ExtensionManager $manager;
    private int $masterAdminId = 0;
    private string $sessionId = '';

    private function bootApp(): void
    {
        $this->app = new Application();
        $this->app->boot();
        $c = $this->app->container();

        $config = $c->get(ConfigInterface::class);
        if ($config instanceof ConfigRepository) {
            $config->set(ConfigKey::TRUSTED_HOSTS, ['localhost', '127.0.0.1', 'itirof.com', '*.itirof.com']);
        }

        $migrations = $c->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $migrations);
        $migrations->migrate();

        $themes = $c->get(ThemeManager::class);
        if ($themes instanceof ThemeManager) {
            $themes->activate('default');
            $themes->activateAdmin('admin-default');
        }

        $manager = $c->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $this->manager = $manager;
        foreach (['menu', 'pagebuilder', 'confession', 'franchise'] as $slug) {
            $this->manager->install($slug);
            $this->manager->attach($slug);
        }

        $seeder = $c->get(ConfessionDatabaseSeeder::class);
        if ($seeder instanceof ConfessionDatabaseSeeder) {
            $seeder->run();
        }

        $users = $c->get(UserRepositoryInterface::class);
        $roles = $c->get(RoleRepositoryInterface::class);
        $permissions = $c->get(PermissionRepositoryInterface::class);
        $userRoles = $c->get(UserRoleRepository::class);
        $rolePerms = $c->get(RolePermissionRepository::class);
        self::assertInstanceOf(UserRepositoryInterface::class, $users);
        self::assertInstanceOf(RoleRepositoryInterface::class, $roles);
        self::assertInstanceOf(PermissionRepositoryInterface::class, $permissions);
        self::assertInstanceOf(UserRoleRepository::class, $userRoles);
        self::assertInstanceOf(RolePermissionRepository::class, $rolePerms);

        foreach (PermissionKey::cases() as $perm) {
            if ($permissions->findByKey($perm->value) === null) {
                $permissions->save(new Permission([PermissionColumn::KEY_NAME->value => $perm->value, PermissionColumn::EXTENSION->value => null]));
            }
        }

        $adminRole = $roles->save(new Role([RoleColumn::SLUG->value => 'admin', RoleColumn::NAME_KEY->value => 'auth.role.admin']));
        $roleId = (int) $adminRole->id();
        foreach (Permission::query()->findAll() as $permission) {
            if ($permission instanceof Permission && $permission->id() !== null) {
                $rolePerms->grant($roleId, $permission->id());
            }
        }

        $masterAdmin = $users->save(new User([
            UserColumn::NAME->value => 'Master Owner',
            UserColumn::EMAIL->value => 'owner@itirof.com',
            UserColumn::PASSWORD_HASH->value => (string) password_hash('Secret!234', PASSWORD_ARGON2ID),
            UserColumn::STATUS->value => UserStatus::ACTIVE->value,
            UserColumn::LOCALE->value => 'tr',
        ]));
        $this->masterAdminId = (int) $masterAdmin->id();
        $userRoles->assign($this->masterAdminId, $roleId);
    }

    private function loginAs(int $userId): string
    {
        $ctx = $this->app->container()->get(SiteContextInterface::class);
        if ($ctx instanceof SiteContextInterface) {
            $ctx->resetToPrimary('itirof.com');
        }
        $cache = $this->app->container()->get(CacheStoreInterface::class);
        $session = $this->app->container()->get(SessionInterface::class);
        $csrf = $this->app->container()->get(CsrfGuardInterface::class);
        self::assertInstanceOf(CacheStoreInterface::class, $cache);
        self::assertInstanceOf(SessionInterface::class, $session);
        self::assertInstanceOf(CsrfGuardInterface::class, $csrf);

        $cache->setContext('itirof.com', Locale::TR);
        $now = time();
        $this->sessionId = $session->start($this->sessionId !== '' ? $this->sessionId : null, $now);
        $session->set(SessionKey::USER_ID, $userId);
        $session->set(SessionKey::CREATED_AT, $now);
        $session->set(SessionKey::LAST_ACTIVE_AT, $now);

        return $csrf->token();
    }

    private function getReq(string $url, array $headers = [], array $query = []): ResponseInterface
    {
        return $this->app->handle(new ServerRequest('GET', new Uri($url), $headers, cookieParams: $this->sessionId !== '' ? ['sid' => $this->sessionId] : [], queryParams: $query));
    }

    private function postJson(string $url, array $body, string $csrfToken): ResponseInterface
    {
        return $this->app->handle(new ServerRequest('POST', new Uri($url), ['Accept' => 'application/json', 'X-CSRF-Token' => $csrfToken], cookieParams: $this->sessionId !== '' ? ['sid' => $this->sessionId] : [], parsedBody: $body));
    }

    public function test_setup_mode_choice_subdomain_provisioning_cross_site_isolation_and_master_override(): void
    {
        $this->bootApp();
        $c = $this->app->container();
        $csrfToken = $this->loginAs($this->masterAdminId);

        $adminPage = $this->getReq('http://itirof.com/tr/yonetim/bayilik');
        self::assertSame(HttpStatus::OK->value, $adminPage->getStatusCode());
        self::assertStringContainsString('Kurarken direkt genel itiraf sistemi ister misiniz?', (string) $adminPage->getBody());

        $setupResp = $this->postJson('http://itirof.com/tr/yonetim/bayilik/kurulum', [
            'root_domain' => 'itirof.com',
            'network_mode' => FranchiseNetworkMode::DIRECTORY_ONLY->value,
            'allow_applications' => '1',
            'reserved_subdomains' => 'www,admin,yonetim,api',
        ], $csrfToken);
        self::assertSame(HttpStatus::OK->value, $setupResp->getStatusCode());

        $rootRedirect = $this->getReq('http://itirof.com/tr/itiraflar');
        self::assertSame(HttpStatus::FOUND->value, $rootRedirect->getStatusCode());
        self::assertSame('/tr/topluluklar', $rootRedirect->getHeaderLine('Location'));

        $this->postJson('http://itirof.com/tr/yonetim/bayilik/kurulum', [
            'root_domain' => 'itirof.com',
            'network_mode' => FranchiseNetworkMode::GENERAL_HUB->value,
            'allow_applications' => '1',
            'reserved_subdomains' => 'www,admin,yonetim,api',
        ], $csrfToken);

        $reservedAttempt = $this->postJson('http://itirof.com/tr/topluluklar/basvur', [
            'subdomain' => 'admin',
            'title' => 'Reserved Subdomain',
            'applicant_name' => 'Hacker',
            'applicant_email' => 'hacker@example.com',
            'message' => 'Test',
        ], $csrfToken);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY->value, $reservedAttempt->getStatusCode());

        $applyEge = $this->postJson('http://itirof.com/tr/topluluklar/basvur', [
            'subdomain' => 'ege',
            'title' => 'Ege Üniversitesi İtiraf',
            'applicant_name' => 'Ege Admin',
            'applicant_email' => 'admin@ege.edu.tr',
            'message' => 'Ege kampüs topluluğu',
        ], $csrfToken);
        self::assertSame(HttpStatus::CREATED->value, $applyEge->getStatusCode());
        $applyData = json_decode((string) $applyEge->getBody(), true);
        $appId = is_array($applyData) && is_array($applyData['data'] ?? null) && is_int($applyData['data']['application_id'] ?? null) ? $applyData['data']['application_id'] : 0;
        self::assertGreaterThan(0, $appId);

        self::assertSame(HttpStatus::OK->value, $this->postJson('http://itirof.com/tr/yonetim/bayilik/basvuru', [
            'application_id' => (string) $appId,
            'decision' => 'approved',
            'owner_password' => 'EgeSecret!2026',
        ], $csrfToken)->getStatusCode());

        self::assertSame(HttpStatus::OK->value, $this->postJson('http://itirof.com/tr/yonetim/bayilik/olustur', [
            'subdomain' => 'ytu',
            'title' => 'YTÜ İtiraf',
            'description' => 'Yıldız Teknik Üniversitesi',
            'owner_email' => 'admin@ytu.edu.tr',
            'owner_password' => 'YtuSecret!2026',
        ], $csrfToken)->getStatusCode());

        $sitesRepo = $c->get(FranchiseSiteRepository::class);
        $siteContext = $c->get(SiteContextInterface::class);
        $usersRepo = $c->get(UserRepositoryInterface::class);
        $schema = $c->get(SchemaBuilder::class);
        self::assertInstanceOf(FranchiseSiteRepository::class, $sitesRepo);
        self::assertInstanceOf(SiteContextInterface::class, $siteContext);
        self::assertInstanceOf(UserRepositoryInterface::class, $usersRepo);
        self::assertInstanceOf(SchemaBuilder::class, $schema);

        $egeSite = $sitesRepo->findBySubdomain('ege');
        $ytuSite = $sitesRepo->findBySubdomain('ytu');
        self::assertNotNull($egeSite);
        self::assertNotNull($ytuSite);
        self::assertSame('s1_', $egeSite->tablePrefix());
        self::assertSame('s2_', $ytuSite->tablePrefix());

        $siteContext->withSite((int) $egeSite->id(), 'ege', 's1_', static function () use ($usersRepo, $schema): void {
            self::assertTrue($schema->hasTable(ConfessionTable::CONFESSIONS));
            self::assertNotNull($usersRepo->findByEmail('admin@ege.edu.tr'));
            self::assertNull($usersRepo->findByEmail('admin@ytu.edu.tr'));
        });
        $siteContext->withSite((int) $ytuSite->id(), 'ytu', 's2_', static function () use ($usersRepo, $schema): void {
            self::assertTrue($schema->hasTable(ConfessionTable::CONFESSIONS));
            self::assertNotNull($usersRepo->findByEmail('admin@ytu.edu.tr'));
            self::assertNull($usersRepo->findByEmail('admin@ege.edu.tr'));
        });

        self::assertNull($usersRepo->findByEmail('admin@ege.edu.tr'));
        self::assertStringContainsString('Ege Üniversitesi İtiraf', (string) $this->getReq('http://ege.itirof.com/tr/itiraflar')->getBody());
        self::assertStringContainsString('YTÜ İtiraf', (string) $this->getReq('http://ytu.itirof.com/tr/itiraflar')->getBody());

        $csrfToken = $this->loginAs($this->masterAdminId);
        $this->postJson('http://itirof.com/tr/yonetim/bayilik/durum', ['site_id' => (string) $egeSite->id(), 'status' => FranchiseSiteStatus::SUSPENDED->value], $csrfToken);
        self::assertSame(HttpStatus::SERVICE_UNAVAILABLE->value, $this->getReq('http://ege.itirof.com/tr/itiraflar')->getStatusCode());

        $this->postJson('http://itirof.com/tr/yonetim/bayilik/durum', ['site_id' => (string) $egeSite->id(), 'status' => FranchiseSiteStatus::ACTIVE->value], $csrfToken);
        $this->postJson('http://itirof.com/tr/yonetim/bayilik/durum', ['site_id' => (string) $ytuSite->id(), 'status' => FranchiseSiteStatus::CLOSED->value], $csrfToken);
        self::assertSame(410, $this->getReq('http://ytu.itirof.com/tr/itiraflar')->getStatusCode());

        $ssoIssue = $this->postJson('http://itirof.com/tr/yonetim/bayilik/sso', ['site_id' => (string) $egeSite->id()], $csrfToken);
        self::assertSame(HttpStatus::OK->value, $ssoIssue->getStatusCode());
        $ssoPayload = json_decode((string) $ssoIssue->getBody(), true);
        $token = is_array($ssoPayload) && is_array($ssoPayload['data'] ?? null) && is_string($ssoPayload['data']['token'] ?? null) ? $ssoPayload['data']['token'] : '';
        self::assertNotSame('', $token);

        $ssoConsume = $this->getReq('http://ege.itirof.com/tr/topluluklar/yonetim-gecis', ['Accept' => 'application/json'], ['token' => $token]);
        self::assertSame(HttpStatus::OK->value, $ssoConsume->getStatusCode());

        $session = $c->get(SessionInterface::class);
        self::assertInstanceOf(SessionInterface::class, $session);
        $this->sessionId = $session->id();
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->getReq('http://ege.itirof.com/tr/yonetim/bayilik')->getStatusCode());
        self::assertSame(HttpStatus::FORBIDDEN->value, $this->getReq('http://ege.itirof.com/tr/topluluklar/yonetim-gecis', ['Accept' => 'application/json'], ['token' => $token])->getStatusCode());

        $this->manager->detach('franchise');
        $nav = $c->get(AdminNavigationRegistryInterface::class);
        self::assertInstanceOf(AdminNavigationRegistryInterface::class, $nav);
        $keys = array_map(static fn(mixed $item): string => $item instanceof AdminNavItem ? $item->key : '', $nav->all());
        self::assertNotContains('ext.franchise', $keys);
    }
}
