<?php

declare(strict_types=1);

namespace Tests\Unit\I18n;

use App\Config\FileConfig;
use App\I18n\CatalogStore;
use PHPUnit\Framework\TestCase;

final class CatalogStoreTest extends TestCase
{
    private string $root;
    private FileConfig $fileConfig;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'catalog_store_' . bin2hex(random_bytes(4));
        mkdir($this->root . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache', 0775, true);
        $this->fileConfig = new FileConfig($this->root);
        CatalogStore::reset();
    }

    protected function tearDown(): void
    {
        CatalogStore::reset();
        foreach (glob($this->fileConfig->path(FileConfig::STORAGE_CACHE, '*')) ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->fileConfig->path(FileConfig::STORAGE_CACHE));
        rmdir($this->fileConfig->path('storage'));
        rmdir($this->root);
    }

    public function test_fresh_returns_data_only_inside_revalidation_window(): void
    {
        $trusting = new CatalogStore($this->fileConfig, 3600);
        $trusting->put('core::en', 10, ['a.b' => 'value']);

        self::assertSame(['a.b' => 'value'], $trusting->fresh('core::en'));
        self::assertNull($trusting->fresh('core::tr'));
        self::assertNull((new CatalogStore($this->fileConfig, 0))->fresh('core::en'));
    }

    public function test_matching_requires_identical_stamp_and_renews_the_window(): void
    {
        $store = new CatalogStore($this->fileConfig, 0);
        $store->put('core::en', 10, ['k' => 'v']);

        self::assertSame(['k' => 'v'], $store->matching('core::en', 10));
        self::assertNull($store->matching('core::en', 11));
        self::assertNull($store->matching('missing', 10));
        self::assertSame(['k' => 'v'], (new CatalogStore($this->fileConfig, 3600))->fresh('core::en'));
    }

    public function test_empty_catalogs_are_cached_as_valid_entries(): void
    {
        $store = new CatalogStore($this->fileConfig, 3600);
        $store->put('vendor/x::tr', 0, []);

        self::assertSame([], $store->fresh('vendor/x::tr'));
    }

    public function test_persisted_file_is_loaded_and_malformed_entries_are_ignored(): void
    {
        $now = time();
        file_put_contents($this->fileConfig->path(FileConfig::STORAGE_CACHE, 'i18n_catalogs.json'), (string) json_encode([
            'core::en' => ['stamp' => 5, 'checked' => $now, 'data' => ['x' => 'y']],
            'core::en::legacy' => ['x' => 'y'],
            'core::tr' => ['stamp' => 'bad', 'checked' => $now, 'data' => []],
        ]));
        $store = new CatalogStore($this->fileConfig, 3600);

        self::assertSame(['x' => 'y'], $store->fresh('core::en'));
        self::assertNull($store->fresh('core::en::legacy'));
        self::assertNull($store->fresh('core::tr'));
    }

    public function test_reset_drops_in_memory_state_without_touching_the_file(): void
    {
        $store = new CatalogStore($this->fileConfig, 3600);
        $store->put('core::en', 1, ['a' => 'b']);
        CatalogStore::reset();

        self::assertNull($store->fresh('core::en'));
    }
}
