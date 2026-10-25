<?php

declare(strict_types=1);

namespace App\Database;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\ContainerInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\SeederInterface;
use App\Kernel\Container;

final readonly class SeederRunner
{
    public function __construct(
        private ContainerInterface $container = new Container(),
        private FileConfig $fileConfig = new FileConfig(),
        private FileLoaderInterface $fileLoader = new FileLoader(),
    ) {}

    public function run(?string $directory = null): array
    {
        $targetDir = $directory ?? $this->fileConfig->path(FileConfig::SEEDERS);
        if (!is_dir($targetDir)) {
            return [];
        }

        $files = glob($targetDir . '/*.php');
        if (!is_array($files)) {
            return [];
        }
        sort($files);

        $seeded = [];
        foreach ($files as $file) {
            $seeder = $this->fileLoader->loadPhpValue($file);
            if (is_string($seeder) && class_exists($seeder)) {
                $seeder = $this->container->get($seeder);
            }
            if ($seeder instanceof SeederInterface) {
                $seeder->run();
                $seeded[] = basename($file, '.php');
            }
        }

        if ($directory === null || $targetDir === $this->fileConfig->path(FileConfig::SEEDERS)) {
            foreach ($this->container->tagged(SeederInterface::class) as $taggedSeeder) {
                if ($taggedSeeder instanceof SeederInterface) {
                    $taggedSeeder->run();
                    $seeded[] = $taggedSeeder::class;
                }
            }
        }

        return $seeded;
    }
}
