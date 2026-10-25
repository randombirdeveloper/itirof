<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Cache\FileCache;
use App\Cache\RedisCache;
use App\Config\ConfigRepository;
use App\Database\ConnectionManager;
use App\Database\SchemaBuilder;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\TableName;
use App\Exceptions\ExtensionException;
use App\Extensions\ManifestValidator;
use App\Support\SiteContext;
use PHPUnit\Framework\TestCase;

final class SiteContextTest extends TestCase
{
    public function test_site_context_prefixes_site_tables_and_preserves_global_tables(): void
    {
        $ctx = new SiteContext();
        $ctx->pinGlobalTable('fr_sites', 'fr_settings');

        self::assertTrue($ctx->isPrimary());
        self::assertSame('users', $ctx->prefixTable(TableName::USERS));
        self::assertSame('fr_sites', $ctx->prefixTable('fr_sites'));

        $ctx->switchSite(1, 'ege', 'ege.itirof.com', 's1_');
        self::assertFalse($ctx->isPrimary());
        self::assertSame(1, $ctx->siteId());
        self::assertSame('ege', $ctx->siteKey());
        self::assertSame('ege.itirof.com', $ctx->host());
        self::assertSame('s1_', $ctx->tablePrefix());
        self::assertSame('site_1', $ctx->cacheNamespace());
        self::assertSame('sites/1', $ctx->uploadSubdir());
        self::assertSame('s1_users', $ctx->prefixTable(TableName::USERS));
        self::assertSame('extensions', $ctx->prefixTable(TableName::EXTENSIONS));
        self::assertSame('fr_sites', $ctx->prefixTable('fr_sites'));

        $ctx->resetToPrimary('itirof.com');
        self::assertTrue($ctx->isPrimary());
        self::assertSame('users', $ctx->prefixTable(TableName::USERS));
    }

    public function test_schema_builder_and_connection_manager_scope_tables_by_site_context(): void
    {
        $config = new ConfigRepository([
            ConfigKey::APP_ENV->value => Environment::TESTING->value,
            ConfigKey::DB_DRIVER->value => 'sqlite',
            ConfigKey::DB_NAME->value => ':memory:',
        ]);
        $ctx = new SiteContext();
        $ctx->pinGlobalTable('fr_sites');
        $connection = new ConnectionManager($config, $ctx);
        $schema = new SchemaBuilder($connection, $ctx);

        $schema->create('fr_sites')
            ->id()
            ->string('subdomain', 64)
            ->build();
        $schema->create(TableName::USERS)
            ->id()
            ->string('email', 190)
            ->build();

        $ctx->withSite(1, 'ege', 's1_', static function () use ($schema): void {
            $schema->create(TableName::USERS)
                ->id()
                ->string('email', 190)
                ->build();
        });

        self::assertTrue($schema->hasTable(TableName::USERS));
        $ctx->withSite(1, 'ege', 's1_', static function () use ($schema): void {
            self::assertTrue($schema->hasTable(TableName::USERS));
            self::assertTrue($schema->hasTable('fr_sites'));
        });
        $ctx->withSite(2, 'ytu', 's2_', static function () use ($schema): void {
            self::assertFalse($schema->hasTable(TableName::USERS));
            self::assertTrue($schema->hasTable('fr_sites'));
        });
    }

    public function test_redis_and_file_cache_isolate_keys_across_site_contexts(): void
    {
        $config = new ConfigRepository([
            ConfigKey::APP_ENV->value => Environment::TESTING->value,
        ]);
        $ctx = new SiteContext();
        $redisCache = new RedisCache($config, null, null, $ctx);
        $fileCache = new FileCache(siteContext: $ctx);

        $redisCache->set('feed_count', 10);
        $fileCache->set('feed_count', 10);

        $ctx->withSite(1, 'ege', 's1_', static function () use ($redisCache, $fileCache): void {
            self::assertNull($redisCache->get('feed_count'));
            self::assertNull($fileCache->get('feed_count'));
            $redisCache->set('feed_count', 42);
            $fileCache->set('feed_count', 42);
            self::assertSame(42, $redisCache->get('feed_count'));
            self::assertSame(42, $fileCache->get('feed_count'));
            $fileCache->clear();
        });

        self::assertSame(10, $redisCache->get('feed_count'));
        self::assertSame(10, $fileCache->get('feed_count'));
        $redisCache->clear();
        $fileCache->clear();
    }

    public function test_manifest_validator_accepts_platform_and_site_scopes(): void
    {
        $validator = new ManifestValidator();
        $base = [
            'name' => 'vendor/franchise',
            'version' => '1.0.0',
            'type' => 'extension',
            'scope' => 'platform',
            'namespace' => 'Extensions\\Franchise',
            'provider' => 'Extensions\\Franchise\\FranchiseProvider',
        ];
        $validator->validateExtension($base);

        $base['scope'] = 'invalid';
        $this->expectException(ExtensionException::class);
        $validator->validateExtension($base);
    }
}
