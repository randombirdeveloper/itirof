<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Config\FileConfig;
use App\Contracts\CacheStoreInterface;
use App\Contracts\CommandInterface;
use App\Contracts\TranslatorInterface;
use App\Database\SeederRunner;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\I18n\Translator;

final readonly class SeedCommand implements CommandInterface
{
    public function __construct(
        private SeederRunner $runner = new SeederRunner(),
        private FileConfig $fileConfig = new FileConfig(),
        private TranslatorInterface $translator = new Translator(),
        private ?CacheStoreInterface $cache = null,
    ) {}

    public function name(): CommandName
    {
        return CommandName::DB_SEED;
    }

    public function execute(array $arguments = []): string
    {
        $this->runner->run($this->fileConfig->path(FileConfig::SEEDERS));
        $this->cache?->clear();

        return $this->translator->get(LangKey::CLI_SEED_DONE);
    }
}
