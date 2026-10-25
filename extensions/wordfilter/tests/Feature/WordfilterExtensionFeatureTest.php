<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Tests\Feature;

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
use Extensions\Confession\Seeders\ConfessionDatabaseSeeder;
use Extensions\Wordfilter\Enums\WordfilterMatchMode;
use Extensions\Wordfilter\Enums\WordfilterPermission;
use Extensions\Wordfilter\Repositories\WordfilterHitRepository;
use Extensions\Wordfilter\Seeders\WordfilterDatabaseSeeder;
use Extensions\Wordfilter\Services\TermNormalizer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class WordfilterExtensionFeatureTest extends TestCase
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

        foreach (['menu', 'pagebuilder', 'confession', 'wordfilter'] as $slug) {
            $this->manager->install($slug);
            $this->manager->attach($slug);
        }

        $confessionSeeder = $this->app->container()->get(ConfessionDatabaseSeeder::class);
        self::assertInstanceOf(ConfessionDatabaseSeeder::class, $confessionSeeder);
        $confessionSeeder->run();

        $wfSeeder = $this->app->container()->get(WordfilterDatabaseSeeder::class);
        self::assertInstanceOf(WordfilterDatabaseSeeder::class, $wfSeeder);
        $wfSeeder->run();

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernel::class, $kernel);
        $this->httpKernel = $kernel;
    }

    protected function tearDown(): void
    {
        foreach (['wordfilter', 'confession', 'pagebuilder', 'menu'] as $slug) {
            try {
                $this->manager->detach($slug);
                $this->manager->uninstall($slug);
            } catch (\Throwable) {
            }
        }
    }

    public function test_term_normalizer_and_confession_rejection_on_banned_word(): void
    {
        $normalizer = new TermNormalizer();
        $target = $normalizer->normalize('ŞüpheliKüfür');
        self::assertSame('suphelikufur', $target);
        self::assertTrue($normalizer->matches('Bu metinde ş.ü.p.h.e.l.i.k.ü.f.ü.r var', $target, WordfilterMatchMode::WORD));
        self::assertTrue($normalizer->matches('5uphel1kufur içerik', $target, WordfilterMatchMode::WORD));

        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        try {
            $this->dispatchPost('/tr/itiraflar/gonder', [
                'category_id' => 1,
                'author_role_id' => 1,
                'author_alias' => 'Anonim #1001',
                'title' => 'Normal Başlık Denemesi',
                'body' => 'Bu itiraf içerisinde k.u.m.a.r.h.a.n.e reklamı yer almaktadır.',
                'tags' => 'test',
            ]);
            self::fail('Expected ValidationException was not thrown.');
        } catch (\App\Exceptions\ValidationException $exception) {
            self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY, $exception->status);
            $bodyErrors = $exception->errors['body'] ?? [];
            self::assertIsArray($bodyErrors);
            self::assertNotEmpty($bodyErrors);
            $firstErr = is_string($bodyErrors[0] ?? null) ? $bodyErrors[0] : '';
            self::assertStringContainsString('kumarhane', $firstErr);
        }

        $hitsRepo = $this->app->container()->get(WordfilterHitRepository::class);
        self::assertInstanceOf(WordfilterHitRepository::class, $hitsRepo);
        self::assertSame(1, $hitsRepo->countAll());

        $this->manager->detach('wordfilter');
        $allowedResp = $this->dispatchPost('/tr/itiraflar/gonder', [
            'category_id' => 1,
            'author_role_id' => 1,
            'author_alias' => 'Anonim #1001',
            'title' => 'Normal Başlık Denemesi',
            'body' => 'Bu itiraf içerisinde kumarhane kelimesi filtre ayrıldığında geçer.',
            'tags' => 'test',
        ]);
        self::assertSame(HttpStatus::CREATED->value, $allowedResp->getStatusCode());
    }

    public function test_admin_can_manage_banned_words_and_settings(): void
    {
        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $this->authenticateAdmin();

        $adminPage = $this->dispatchGet('/tr/yonetim/yasakli-kelimeler');
        self::assertSame(HttpStatus::OK->value, $adminPage->getStatusCode());
        self::assertStringContainsString('Yasaklı Kelime Filtresi', (string) $adminPage->getBody());

        $storeResp = $this->dispatchPost('/tr/yonetim/yasakli-kelimeler/ekle', [
            'terms' => 'yasakkelime1, yasakkelime2',
            'match_mode' => 'word',
        ]);
        self::assertSame(HttpStatus::CREATED->value, $storeResp->getStatusCode());
        $storeJson = json_decode((string) $storeResp->getBody(), true);
        self::assertIsArray($storeJson);
        $storeData = is_array($storeJson['data'] ?? null) ? $storeJson['data'] : [];
        $items = is_array($storeData['items'] ?? null) ? $storeData['items'] : [];
        self::assertCount(2, $items);
        $firstItem = is_array($items[0] ?? null) ? $items[0] : [];
        $firstTermId = is_int($firstItem['id'] ?? null) ? $firstItem['id'] : 0;
        self::assertGreaterThan(0, $firstTermId);

        $toggleResp = $this->dispatchPost('/tr/yonetim/yasakli-kelimeler/durum', [
            'term_id' => $firstTermId,
        ]);
        self::assertSame(HttpStatus::OK->value, $toggleResp->getStatusCode());

        $settingsResp = $this->dispatchPost('/tr/yonetim/yasakli-kelimeler/ayarlar', [
            'enabled' => 1,
            'reveal_term' => 0,
        ]);
        self::assertSame(HttpStatus::OK->value, $settingsResp->getStatusCode());

        $deleteResp = $this->dispatchPost('/tr/yonetim/yasakli-kelimeler/sil', [
            'term_id' => $firstTermId,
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
            UserColumn::NAME->value => 'Wordfilter Admin',
            UserColumn::EMAIL->value => 'wordfilter-admin@example.com',
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::TR,
        ]));
        $role = $roles->save(new Role([
            RoleColumn::SLUG->value => 'wordfilter_admin_role',
            RoleColumn::NAME_KEY->value => 'Wordfilter Admin',
        ]));

        foreach ([WordfilterPermission::VIEW->value, WordfilterPermission::MANAGE->value] as $key) {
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
