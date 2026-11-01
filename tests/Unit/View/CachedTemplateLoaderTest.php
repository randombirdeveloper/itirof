<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use App\Cache\RevalidatingStore;
use App\Config\FileConfig;
use App\View\CachedTemplateLoader;
use PHPUnit\Framework\TestCase;

final class CachedTemplateLoaderTest extends TestCase
{
    private string $root;
    private string $template;
    private FileConfig $fileConfig;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'template_loader_' . bin2hex(random_bytes(4));
        mkdir($this->root . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache', 0775, true);
        mkdir($this->root . DIRECTORY_SEPARATOR . 'views', 0775, true);
        $this->template = $this->root . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'page.twig';
        file_put_contents($this->template, 'hello');
        touch($this->template, time() - 100);
        $this->fileConfig = new FileConfig($this->root);
        RevalidatingStore::reset();
    }

    protected function tearDown(): void
    {
        RevalidatingStore::reset();
        unlink($this->template);
        rmdir($this->root . DIRECTORY_SEPARATOR . 'views');
        foreach (glob($this->fileConfig->path(FileConfig::STORAGE_CACHE, '*')) ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->fileConfig->path(FileConfig::STORAGE_CACHE));
        rmdir($this->fileConfig->path('storage'));
        rmdir($this->root);
    }

    public function test_modified_template_is_reported_stale_without_a_freshness_store(): void
    {
        $loader = $this->loader(null);
        $compiledAt = time() - 50;
        self::assertTrue($loader->isFresh('page.twig', $compiledAt));
        touch($this->template, time() - 10);
        clearstatcache();

        self::assertFalse($loader->isFresh('page.twig', $compiledAt));
    }

    public function test_template_checked_inside_the_window_is_trusted_even_after_modification(): void
    {
        $loader = $this->loader($this->store(3600));
        $compiledAt = time() - 50;

        self::assertTrue($loader->isFresh('page.twig', $compiledAt));
        touch($this->template, time() - 10);
        clearstatcache();

        self::assertTrue($loader->isFresh('page.twig', $compiledAt));
    }

    public function test_template_is_revalidated_against_mtime_when_the_window_is_zero(): void
    {
        $loader = $this->loader($this->store(0));
        $compiledAt = time() - 50;

        self::assertTrue($loader->isFresh('page.twig', $compiledAt));
        touch($this->template, time() - 10);
        clearstatcache();

        self::assertFalse($loader->isFresh('page.twig', $compiledAt));
    }

    private function loader(?RevalidatingStore $freshness): CachedTemplateLoader
    {
        return new CachedTemplateLoader([$this->root . DIRECTORY_SEPARATOR . 'views'], '', 'paths', $freshness);
    }

    private function store(int $window): RevalidatingStore
    {
        return new RevalidatingStore($this->fileConfig, FileConfig::CACHE_FILE_TWIG_FRESHNESS, $window);
    }
}
