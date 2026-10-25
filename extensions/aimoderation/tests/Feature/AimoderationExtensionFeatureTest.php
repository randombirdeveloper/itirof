<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Tests\Feature;

use App\Config\EnvironmentLoader;
use App\Config\FileConfig;
use App\Contracts\AuthServiceInterface;
use App\Contracts\ContentScreenerInterface;
use App\Contracts\HttpClientInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\PermissionRepositoryInterface;
use App\Contracts\RoleRepositoryInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\UserRepositoryInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\DTO\ContentScreeningSubject;
use App\Entities\BaseEntity;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\HttpMethod;
use App\Enums\HttpStatus;
use App\Enums\Locale;
use App\Enums\RoleColumn;
use App\Enums\ScreeningDecision;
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
use Extensions\Aimoderation\Enums\AimoderationPermission;
use Extensions\Aimoderation\Enums\AiProvider;
use Extensions\Aimoderation\Listeners\AimoderationScreenListener;
use Extensions\Aimoderation\Repositories\AimoderationSettingRepository;
use Extensions\Aimoderation\Repositories\AimoderationUsageRepository;
use Extensions\Aimoderation\Repositories\AimoderationVerdictRepository;
use Extensions\Aimoderation\Seeders\AimoderationDatabaseSeeder;
use Extensions\Aimoderation\Services\AimoderationService;
use Extensions\Aimoderation\Services\AiProviderClient;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class AimoderationExtensionFeatureTest extends TestCase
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

        $this->manager->install('aimoderation');
        $this->manager->attach('aimoderation');

        $aiSeeder = $this->app->container()->get(AimoderationDatabaseSeeder::class);
        self::assertInstanceOf(AimoderationDatabaseSeeder::class, $aiSeeder);
        $aiSeeder->run();

        $kernel = $this->app->container()->get(HttpKernelInterface::class);
        self::assertInstanceOf(HttpKernel::class, $kernel);
        $this->httpKernel = $kernel;
    }

    protected function tearDown(): void
    {
        try {
            $this->manager->detach('aimoderation');
            $this->manager->uninstall('aimoderation');
        } catch (\Throwable) {
        }
    }

    public function test_all_six_ai_providers_and_screening_reject_and_flag(): void
    {
        $fakeHttp = new class implements HttpClientInterface {
            public int $nextSexualScore = 88;
            public array $calledUrls = [];

            public function allowHost(string $host): void {}

            public function validateTargetUrl(string $url): string
            {
                return $url;
            }

            public function get(string $url, array $headers = [], int $timeoutSeconds = 5): array
            {
                return ['status' => 200, 'body' => '', 'headers' => []];
            }

            public function postJson(string $url, array $payload, array $headers = [], int $timeoutSeconds = 5): array
            {
                $this->calledUrls[] = $url;
                $scoresJson = json_encode(['scores' => ['sexual' => $this->nextSexualScore, 'sexual_minors' => 0, 'harassment' => 10, 'hate' => 0, 'violence' => 0, 'self_harm' => 0, 'personal_data' => 0]]) ?: '{}';
                if (str_contains($url, 'api.anthropic.com')) {
                    $body = json_encode(['content' => [['type' => 'text', 'text' => $scoresJson]]]) ?: '{}';
                } elseif (str_contains($url, 'generativelanguage.googleapis.com')) {
                    $body = json_encode(['candidates' => [['content' => ['parts' => [['text' => $scoresJson]]]]]]) ?: '{}';
                } else {
                    $body = json_encode(['choices' => [['message' => ['content' => $scoresJson]]]]) ?: '{}';
                }

                return ['status' => 200, 'body' => $body, 'headers' => []];
            }
        };

        $envOverrides = [];
        foreach (AiProvider::cases() as $provider) {
            $envOverrides[$provider->envKey()] = 'test-key-' . $provider->value;
        }
        $client = new AiProviderClient($fakeHttp, new EnvironmentLoader(overrides: $envOverrides));

        foreach (AiProvider::cases() as $provider) {
            self::assertTrue($client->isKeyConfigured($provider));
            $res = $client->evaluate($provider, $provider->defaultModel(), 'Sample content');
            self::assertIsArray($res);
            self::assertSame($provider->value, $res['provider']);
            $scores = is_array($res['scores'] ?? null) ? $res['scores'] : [];
            self::assertSame(88, $scores['sexual'] ?? 0);
        }
        self::assertCount(6, $fakeHttp->calledUrls);

        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $aiService = new AimoderationService(
            new AimoderationSettingRepository(),
            new AimoderationVerdictRepository(),
            new AimoderationUsageRepository(),
            $client,
            $translator,
        );
        $this->app->container()->instance(AiProviderClient::class, $client);
        $this->app->container()->instance(AimoderationService::class, $aiService);
        $this->app->container()->instance(AimoderationScreenListener::class, new AimoderationScreenListener($aiService));

        $screener = $this->app->container()->get(ContentScreenerInterface::class);
        self::assertInstanceOf(ContentScreenerInterface::class, $screener);

        try {
            $screener->screen(new ContentScreeningSubject(
                context: 'confession',
                fields: ['body' => 'Bu gönderi yüksek müstehcenlik dozu nedeniyle yapay zeka tarafından reddedilmelidir.'],
                locale: Locale::TR,
            ));
            self::fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY, $exception->status);
            $bodyErrors = $exception->errors['body'] ?? [];
            self::assertIsArray($bodyErrors);
            $firstErr = is_string($bodyErrors[0] ?? null) ? $bodyErrors[0] : '';
            self::assertStringContainsString('Müstehcen', $firstErr);
        }

        $fakeHttp->nextSexualScore = 55;
        $flaggedResult = $screener->screen(new ContentScreeningSubject(
            context: 'confession',
            fields: ['body' => 'Bu gönderi inceleme eşiğinde olduğu için beklemede olarak işaretlenmelidir.'],
            locale: Locale::TR,
        ));
        self::assertSame(ScreeningDecision::FLAGGED, $flaggedResult->decision);
    }

    public function test_admin_can_configure_ai_moderation_and_run_sample_test(): void
    {
        $translator = $this->app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $translator->setLocale(Locale::TR);

        $this->authenticateAdmin();

        $adminPage = $this->dispatchGet('/tr/yonetim/yapay-zeka-moderasyonu');
        self::assertSame(HttpStatus::OK->value, $adminPage->getStatusCode());
        $html = (string) $adminPage->getBody();
        self::assertStringContainsString('Çoklu Sağlayıcı Yapay Zeka Moderasyonu', $html);
        self::assertStringContainsString('AI_MODERATION_DEEPSEEK_API_KEY', $html);
        self::assertStringContainsString('AI_MODERATION_GEMINI_API_KEY', $html);

        $settingsResp = $this->dispatchPost('/tr/yonetim/yapay-zeka-moderasyonu/ayarlar', [
            'enabled' => 1,
            'primary_provider' => 'gemini',
            'fallback_provider' => 'deepseek',
            'model' => 'gemini-2.0-flash',
            'reject_threshold' => 75,
            'review_threshold' => 40,
            'daily_cap' => 5000,
            'timeout_seconds' => 5,
            'failure_policy' => 'pending',
        ]);
        self::assertSame(HttpStatus::OK->value, $settingsResp->getStatusCode());

        $testResp = $this->dispatchPost('/tr/yonetim/yapay-zeka-moderasyonu/test', [
            'sample_text' => 'Deneme amaçlı örnek moderasyon metni.',
        ]);
        self::assertSame(HttpStatus::OK->value, $testResp->getStatusCode());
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
            UserColumn::NAME->value => 'AI Moderation Admin',
            UserColumn::EMAIL->value => 'aimod-admin@example.com',
            UserColumn::PASSWORD_HASH->value => $auth->hashPassword('Password123!'),
            UserColumn::STATUS->value => UserStatus::ACTIVE,
            UserColumn::LOCALE->value => Locale::TR,
        ]));
        $role = $roles->save(new Role([
            RoleColumn::SLUG->value => 'aimod_admin_role',
            RoleColumn::NAME_KEY->value => 'AI Moderation Admin',
        ]));

        foreach ([AimoderationPermission::VIEW->value, AimoderationPermission::SETTINGS->value] as $key) {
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
