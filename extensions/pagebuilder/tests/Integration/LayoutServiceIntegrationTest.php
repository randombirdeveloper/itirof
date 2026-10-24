<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Tests\Integration;

use App\Config\FileConfig;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\AuditLog;
use App\Entities\BaseEntity;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\SecurityEvent;
use App\Exceptions\DatabaseException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Extensions\ExtensionManager;
use App\Kernel\Application;
use Extensions\Pagebuilder\Enums\PagebuilderLang;
use Extensions\Pagebuilder\Services\LayoutService;
use PHPUnit\Framework\TestCase;

final class LayoutServiceIntegrationTest extends TestCase
{
    private Application $app;
    private ConnectionManager $connection;
    private ExtensionManager $manager;
    private LayoutService $service;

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

        $manager = $this->app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $this->manager = $manager;
        $this->manager->install('menu');
        $this->manager->attach('menu');
        $this->manager->install('pagebuilder');
        $this->manager->attach('pagebuilder');

        $service = $this->app->container()->get(LayoutService::class);
        self::assertInstanceOf(LayoutService::class, $service);
        $this->service = $service;
    }

    protected function tearDown(): void
    {
        $this->manager->detach('pagebuilder');
        $this->manager->uninstall('pagebuilder');
        $this->manager->detach('menu');
        $this->manager->uninstall('menu');
    }

    public function test_create_slot_validates_format_and_uniqueness(): void
    {
        $layout = $this->service->createSlot('home.main', 1, '127.0.0.1');
        self::assertNotNull($layout->id());
        self::assertSame('home.main', $layout->slot());
        self::assertSame('[]', $layout->draftTree());
        self::assertSame(1, $layout->version());

        try {
            $this->service->createSlot('INVALID SLOT!');
            self::fail('Expected invalid slot validation failure');
        } catch (ValidationException $e) {
            self::assertSame(PagebuilderLang::ERROR_INVALID_SLOT->value, $e->errors['slot'] ?? null);
        }

        try {
            $this->service->createSlot('home.main');
            self::fail('Expected duplicate slot validation failure');
        } catch (ValidationException $e) {
            self::assertSame(PagebuilderLang::ERROR_SLOT_TAKEN->value, $e->errors['slot'] ?? null);
        }
    }

    public function test_save_draft_enforces_optimistic_lock_publish_creates_version_and_rollback_restores_draft(): void
    {
        $layout = $this->service->createSlot('landing.hero', 10, '127.0.0.1');
        $layoutId = $layout->id();
        self::assertNotNull($layoutId);

        $treeV1 = [
            [
                'id' => 'n_aabbccddeeff',
                'type' => 'heading',
                'props' => [
                    'text' => ['en' => 'Welcome V1', 'tr' => 'Hosgeldiniz V1'],
                    'level' => 'h1',
                ],
                'children' => [],
            ],
        ];

        $savedV1 = $this->service->saveDraft($layoutId, $treeV1, 1, 10, '127.0.0.1');
        self::assertSame(2, $savedV1->version());

        try {
            $this->service->saveDraft($layoutId, [], 1, 10, '127.0.0.1');
            self::fail('Expected optimistic lock conflict on stale expectedVersion');
        } catch (DatabaseException $e) {
            self::assertSame(HttpStatus::CONFLICT, $e->status);
            self::assertSame(LangKey::ERROR_OPTIMISTIC_LOCK, $e->langKey);
        }

        $publishedV1 = $this->service->publish($layoutId, 'First release', 10, '127.0.0.1');
        $v1Id = $publishedV1->id();
        self::assertNotNull($v1Id);
        self::assertSame(1, $publishedV1->versionNo());
        self::assertSame('First release', $publishedV1->note());

        $reloadedAfterPublish = $this->service->requireLayout($layoutId);
        self::assertSame($v1Id, $reloadedAfterPublish->publishedVersionId());

        $treeV2 = [
            [
                'id' => 'n_112233445566',
                'type' => 'text',
                'props' => [
                    'body' => ['en' => 'Changed draft', 'tr' => 'Degisen taslak'],
                ],
                'children' => [],
            ],
        ];

        $savedV2 = $this->service->saveDraft($layoutId, $treeV2, $reloadedAfterPublish->version(), 10, '127.0.0.1');
        self::assertStringContainsString('n_112233445566', $savedV2->draftTree());

        $rolledBack = $this->service->rollback($layoutId, $v1Id, 10, '127.0.0.1');
        self::assertStringContainsString('n_aabbccddeeff', $rolledBack->draftTree());
        self::assertStringNotContainsString('n_112233445566', $rolledBack->draftTree());

        try {
            $this->service->rollback($layoutId, 999999, 10, '127.0.0.1');
            self::fail('Expected NotFoundException when rolling back to nonexistent version');
        } catch (NotFoundException $e) {
            self::assertSame(LangKey::ERROR_NOT_FOUND, $e->langKey);
        }

        $auditCount = AuditLog::where('event', SecurityEvent::EXTENSION_ACTION->value)->count();
        self::assertGreaterThanOrEqual(5, $auditCount);
    }
}
