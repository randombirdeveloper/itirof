<?php

declare(strict_types=1);

namespace Extensions\Ship\Tests\Feature;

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
use App\Exceptions\ValidationException;
use App\Extensions\ExtensionManager;
use App\Extensions\ThemeManager;
use App\Http\Message\ServerRequest;
use App\Http\Message\Uri;
use App\Kernel\Application;
use App\Kernel\HttpKernel;
use Extensions\Ship\Enums\ShipGender;
use Extensions\Ship\Enums\ShipPermission;
use Extensions\Ship\Repositories\ShipNameRepository;
use Extensions\Ship\Seeders\ShipDatabaseSeeder;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class ShipExtensionFeatureTest extends TestCase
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

        foreach (['menu', 'pagebuilder', 'ship'] as $slug) {
            $this->manager->install($slug);
            $this->manager->attach($slug);
        }

        $seeder = $this->app->container()->get(ShipDatabaseSeeder::class);
        self::assertInstanceOf(ShipDatabaseSeeder::class, $seeder);
        $seeder->run();

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernel::class, $kernel);
        $this->httpKernel = $kernel;
    }

    protected function tearDown(): void
    {
        foreach (['ship', 'pagebuilder', 'menu'] as $slug) {
            try {
                $this->manager->detach($slug);
                $this->manager->uninstall($slug);
            } catch (\Throwable) {
            }
        }
    }

    public function test_curated_1000_male_and_1000_female_names_and_public_ship_board_flow(): void
    {
        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $namesRepo = $this->app->container()->get(ShipNameRepository::class);
        self::assertInstanceOf(ShipNameRepository::class, $namesRepo);
        self::assertSame(1000, $namesRepo->countByGender(ShipGender::MALE));
        self::assertSame(1000, $namesRepo->countByGender(ShipGender::FEMALE));

        $pageResp = $this->dispatchGet('/tr/shipler');
        self::assertSame(HttpStatus::OK->value, $pageResp->getStatusCode());
        $html = (string) $pageResp->getBody();
        self::assertStringContainsString('Kampüs İsim Ship Panosu', $html);
        self::assertStringContainsString('1000 x 1000', $html);

        $males = $namesRepo->findActiveByGender(ShipGender::MALE, 10)->all();
        $females = $namesRepo->findActiveByGender(ShipGender::FEMALE, 10)->all();
        $mItem = $males[7] ?? null;
        $fItem = $females[7] ?? null;
        $maleId = $mItem instanceof \Extensions\Ship\Entities\ShipName ? (int) ($mItem->id() ?? 0) : 0;
        $femaleId = $fItem instanceof \Extensions\Ship\Entities\ShipName ? (int) ($fItem->id() ?? 0) : 0;
        self::assertGreaterThan(0, $maleId);
        self::assertGreaterThan(0, $femaleId);

        $createResp = $this->dispatchPost('/tr/shipler/olustur', [
            'male_name_id' => $maleId,
            'female_name_id' => $femaleId,
            'note' => 'Mühendislik kütüphanesi uyumu.',
        ], '10.10.0.1');
        self::assertSame(HttpStatus::CREATED->value, $createResp->getStatusCode());
        $createJson = json_decode((string) $createResp->getBody(), true);
        self::assertIsArray($createJson);
        $pairData = is_array($createJson['data'] ?? null) ? $createJson['data'] : [];
        $shipId = is_int($pairData['id'] ?? null) ? $pairData['id'] : 0;
        self::assertGreaterThan(0, $shipId);
        $compatScore = is_int($pairData['compatibility_score'] ?? null) ? $pairData['compatibility_score'] : 0;
        self::assertGreaterThanOrEqual(65, $compatScore);

        try {
            $this->dispatchPost('/tr/shipler/olustur', [
                'male_name_id' => $maleId,
                'female_name_id' => $maleId,
                'note' => 'Geçersiz eşleşme.',
            ], '10.10.0.2');
            self::fail('Expected ValidationException when pairing two male name IDs.');
        } catch (ValidationException $e) {
            self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY, $e->status);
        }

        $voteResp = $this->dispatchPost('/tr/shipler/oy-ver', [
            'ship_id' => $shipId,
        ], '10.10.0.3');
        self::assertSame(HttpStatus::OK->value, $voteResp->getStatusCode());
        $voteJson = json_decode((string) $voteResp->getBody(), true);
        self::assertIsArray($voteJson);
        $voteData = is_array($voteJson['data'] ?? null) ? $voteJson['data'] : [];
        self::assertSame(2, $voteData['vote_count'] ?? 0);

        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);
        $resolved = $hooks->filter('report.target.resolve', null, [
            'target_type' => 'ship',
            'target_id' => $shipId,
            'locale' => 'tr',
        ]);
        self::assertIsArray($resolved);
        self::assertTrue((bool) ($resolved['exists'] ?? false));
    }

    public function test_admin_can_moderate_ships_and_toggle_catalog_names(): void
    {
        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $this->authenticateAdmin();

        $adminPage = $this->dispatchGet('/tr/yonetim/shipler');
        self::assertSame(HttpStatus::OK->value, $adminPage->getStatusCode());
        self::assertStringContainsString('1000 M / 1000 F', (string) $adminPage->getBody());

        $statusResp = $this->dispatchPost('/tr/yonetim/shipler/durum', [
            'ship_id' => 1,
            'status' => 'pending',
        ]);
        self::assertSame(HttpStatus::OK->value, $statusResp->getStatusCode());

        $toggleNameResp = $this->dispatchPost('/tr/yonetim/shipler/isim-durum', [
            'name_id' => 1,
        ]);
        self::assertSame(HttpStatus::OK->value, $toggleNameResp->getStatusCode());

        $settingsResp = $this->dispatchPost('/tr/yonetim/shipler/ayarlar', [
            'enabled' => 1,
            'require_moderation' => 1,
        ]);
        self::assertSame(HttpStatus::OK->value, $settingsResp->getStatusCode());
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
            UserColumn::NAME->value => 'Ship Admin',
            UserColumn::EMAIL->value => 'ship-admin@example.com',
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::TR,
        ]));
        $role = $roles->save(new Role([
            RoleColumn::SLUG->value => 'ship_admin_role',
            RoleColumn::NAME_KEY->value => 'Ship Admin',
        ]));

        foreach ([ShipPermission::VIEW->value, ShipPermission::MODERATE->value, ShipPermission::SETTINGS->value] as $key) {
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
