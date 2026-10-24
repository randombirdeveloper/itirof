<?php

declare(strict_types=1);

namespace Tests\Unit\Config;

use App\Config\FileConfig;
use PHPUnit\Framework\TestCase;

final class FileConfigTest extends TestCase
{
    public function test_resolves_root_and_relative_paths(): void
    {
        $config = new FileConfig('/var/www/html');

        self::assertSame('/var/www/html', $config->root());
        self::assertSame('/var/www/html/config', $config->path(FileConfig::CONFIG));
        self::assertSame('/var/www/html/resources/lang/en/common.php', $config->path(FileConfig::LANG, 'en/common.php'));
        self::assertSame('/var/www/html/storage/logs', $config->path(FileConfig::STORAGE_LOGS));
    }

    public function test_exposes_allowed_roots_and_static_resolution(): void
    {
        $config = new FileConfig();
        $roots = $config->allowedRoots();

        self::assertContains($config->path(FileConfig::CONFIG), $roots);
        self::assertContains($config->path(FileConfig::STORAGE), $roots);
        self::assertSame($config->path(FileConfig::VIEWS, 'home.twig'), FileConfig::resolve(FileConfig::VIEWS, 'home.twig'));
        self::assertSame($config->root(), FileConfig::rootPath());
    }
}
