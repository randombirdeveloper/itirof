<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Config\FileConfig;
use App\Contracts\CacheStoreInterface;
use App\Contracts\CommandInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\I18n\Translator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final readonly class CacheClearCommand implements CommandInterface
{
    public function __construct(
        private CacheStoreInterface $cache,
        private TranslatorInterface $translator = new Translator(),
        private ?FileConfig $fileConfig = null,
    ) {}

    public function name(): CommandName
    {
        return CommandName::CACHE_CLEAR;
    }

    public function execute(array $arguments = []): string
    {
        $this->cache->clear();

        $fc = $this->fileConfig ?? new FileConfig();
        $cacheDir = $fc->path(FileConfig::STORAGE_CACHE);
        $twigDir = $fc->path(FileConfig::STORAGE_CACHE, 'twig');

        if (is_dir($twigDir)) {
            $this->cleanDirectory($twigDir);
        }

        $jsonArtifacts = glob($cacheDir . '/*.json');
        if (is_array($jsonArtifacts)) {
            foreach ($jsonArtifacts as $artifact) {
                if (is_file($artifact) && basename($artifact) !== 'installed.json') {
                    unlink($artifact);
                }
            }
        }

        return $this->translator->get(LangKey::CLI_CACHE_CLEARED);
    }

    private function cleanDirectory(string $dir): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            if ($item instanceof SplFileInfo) {
                if ($item->isDir()) {
                    rmdir($item->getPathname());
                } else {
                    unlink($item->getPathname());
                }
            }
        }
    }
}
