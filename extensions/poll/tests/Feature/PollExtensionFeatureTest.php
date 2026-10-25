<?php

declare(strict_types=1);

namespace Extensions\Poll\Tests\Feature;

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
use Extensions\Poll\Entities\Poll;
use Extensions\Poll\Entities\PollOption;
use Extensions\Poll\Enums\PollPermission;
use Extensions\Poll\Seeders\PollDatabaseSeeder;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class PollExtensionFeatureTest extends TestCase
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

        foreach (['menu', 'pagebuilder', 'confession', 'poll'] as $slug) {
            $this->manager->install($slug);
            $this->manager->attach($slug);
        }

        $confessionSeeder = $this->app->container()->get(ConfessionDatabaseSeeder::class);
        self::assertInstanceOf(ConfessionDatabaseSeeder::class, $confessionSeeder);
        $confessionSeeder->run();

        $pollSeeder = $this->app->container()->get(PollDatabaseSeeder::class);
        self::assertInstanceOf(PollDatabaseSeeder::class, $pollSeeder);
        $pollSeeder->run();

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernel::class, $kernel);
        $this->httpKernel = $kernel;
    }

    protected function tearDown(): void
    {
        foreach (['poll', 'confession', 'pagebuilder', 'menu'] as $slug) {
            try {
                $this->manager->detach($slug);
                $this->manager->uninstall($slug);
            } catch (\Throwable) {
            }
        }
    }

    public function test_sidebar_and_forum_polls_render_and_support_confession_composer_and_voting(): void
    {
        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $homeResp = $this->dispatchGet('/tr/itiraflar');
        self::assertSame(HttpStatus::OK->value, $homeResp->getStatusCode());
        $homeHtml = (string) $homeResp->getBody();
        self::assertStringContainsString('class="sidebar-card poll-sidebar-card"', $homeHtml);
        self::assertStringContainsString('Vize haftasında gece çalışmak için favori mekanın hangisi?', $homeHtml);
        self::assertStringContainsString('name="poll_question"', $homeHtml);

        $submitResp = $this->dispatchGet('/tr/itiraf-et');
        self::assertSame(HttpStatus::OK->value, $submitResp->getStatusCode());
        $submitHtml = (string) $submitResp->getBody();
        self::assertStringContainsString('class="sidebar-card poll-sidebar-card"', $submitHtml);
        self::assertStringContainsString('class="poll-board-section"', $submitHtml);
        self::assertStringContainsString('name="poll_question"', $submitHtml);

        $createConfessionResp = $this->dispatchPost('/tr/itiraflar/gonder', [
            'category_id' => 1,
            'author_role_id' => 1,
            'author_alias' => 'Anonim #9100',
            'title' => 'Kütüphane Gece Çorbası Anketli İtiraf',
            'body' => 'Vize haftasında gece 02:00 sularında kütüphane önünde sıcak çorba dağıtılsa harika olmaz mıydı?',
            'tags' => 'kutuphane, vize',
            'poll_question' => 'Gece 02:00 kütüphane çorbası fikrine katılıyor musun?',
            'poll_option_1' => 'Kesinlikle harika olur',
            'poll_option_2' => 'Kahve indirimi daha iyi olur',
            'poll_option_3' => 'İkisi birden olmalı',
        ]);
        self::assertSame(HttpStatus::CREATED->value, $createConfessionResp->getStatusCode());
        $createJson = json_decode((string) $createConfessionResp->getBody(), true);
        self::assertIsArray($createJson);
        $confessionData = is_array($createJson['data'] ?? null) ? $createJson['data'] : [];
        $confessionId = is_int($confessionData['id'] ?? null) ? $confessionData['id'] : 0;
        $confessionSlug = is_string($confessionData['slug'] ?? null) ? $confessionData['slug'] : '';
        self::assertGreaterThan(0, $confessionId);
        self::assertNotSame('', $confessionSlug);

        $attachedPoll = Poll::query()->where('confession_id', $confessionId)->first();
        self::assertInstanceOf(Poll::class, $attachedPoll);
        $pollId = $attachedPoll->id() ?? 0;
        self::assertGreaterThan(0, $pollId);

        $firstOption = PollOption::query()->where('poll_id', $pollId)->first();
        self::assertInstanceOf(PollOption::class, $firstOption);
        $optionId = $firstOption->id() ?? 0;

        $voteResp = $this->dispatchPost('/tr/anketler/oy-ver', [
            'poll_id' => $pollId,
            'option_id' => $optionId,
        ]);
        self::assertSame(HttpStatus::OK->value, $voteResp->getStatusCode());
        $voteJson = json_decode((string) $voteResp->getBody(), true);
        self::assertIsArray($voteJson);
        $voteData = $voteJson['data'] ?? null;
        self::assertIsArray($voteData);
        self::assertSame(1, $voteData['total_votes'] ?? 0);

        $detailResp = $this->dispatchGet('/tr/itiraf/' . $confessionSlug);
        self::assertSame(HttpStatus::OK->value, $detailResp->getStatusCode());
        $detailHtml = (string) $detailResp->getBody();
        self::assertStringContainsString('class="poll-inline-card"', $detailHtml);
        self::assertStringContainsString('Gece 02:00 kütüphane çorbası fikrine katılıyor musun?', $detailHtml);
    }

    public function test_admin_can_create_update_scope_and_delete_polls(): void
    {
        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $this->authenticateAdminWithPollPermissions();

        $adminPage = $this->dispatchGet('/tr/yonetim/anketler');
        self::assertSame(HttpStatus::OK->value, $adminPage->getStatusCode());
        self::assertStringContainsString('Anket &amp; Oylama Yönetimi', (string) $adminPage->getBody());

        $storeResp = $this->dispatchPost('/tr/yonetim/anketler/olustur', [
            'question_tr' => 'Kampüs ring seferleri yeterli mi?',
            'question_en' => 'Are campus shuttle buses frequent enough?',
            'option_1_tr' => 'Evet yeterli',
            'option_1_en' => 'Yes, sufficient',
            'option_2_tr' => 'Hayır artırılmalı',
            'option_2_en' => 'No, increase frequency',
            'placement' => 'sidebar',
            'page_scope' => 'submit',
            'status' => 'active',
            'is_pinned' => 1,
        ]);
        self::assertSame(HttpStatus::CREATED->value, $storeResp->getStatusCode());
        $storeJson = json_decode((string) $storeResp->getBody(), true);
        self::assertIsArray($storeJson);
        $storeData = $storeJson['data'] ?? null;
        self::assertIsArray($storeData);
        $newPollId = is_int($storeData['id'] ?? null) ? $storeData['id'] : 0;
        self::assertGreaterThan(0, $newPollId);

        $updateResp = $this->dispatchPost('/tr/yonetim/anketler/durum', [
            'poll_id' => $newPollId,
            'status' => 'closed',
            'placement' => 'both',
            'page_scope' => 'home',
        ]);
        self::assertSame(HttpStatus::OK->value, $updateResp->getStatusCode());

        $deleteResp = $this->dispatchPost('/tr/yonetim/anketler/sil', [
            'poll_id' => $newPollId,
        ]);
        self::assertSame(HttpStatus::OK->value, $deleteResp->getStatusCode());
        self::assertNull(Poll::query()->find($newPollId));
    }

    private function authenticateAdminWithPollPermissions(): void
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
            UserColumn::NAME->value => 'Poll Admin',
            UserColumn::EMAIL->value => 'polladmin@example.com',
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::TR,
        ]));
        $role = $roles->save(new Role([
            RoleColumn::SLUG->value => 'poll_admin_role',
            RoleColumn::NAME_KEY->value => 'Poll Admin',
        ]));

        foreach ([PollPermission::VIEW->value, PollPermission::MANAGE->value] as $key) {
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
