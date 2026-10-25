<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Config\FileConfig;
use App\Contracts\CommandInterface;
use App\Contracts\TranslatorInterface;
use App\Database\MigrationRunner;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\I18n\Translator;

final readonly class MigrateCommand implements CommandInterface
{
    private MigrationRunner $runner;

    public function __construct(
        ?MigrationRunner $runner = null,
        private FileConfig $fileConfig = new FileConfig(),
        private TranslatorInterface $translator = new Translator(),
    ) {
        $this->runner = $runner ?? new MigrationRunner();
    }

    public function name(): CommandName
    {
        return CommandName::MIGRATE;
    }

    public function execute(array $arguments = []): string
    {
        $this->runner->migrate($this->fileConfig->path(FileConfig::MIGRATIONS));

        return $this->translator->get(LangKey::CLI_MIGRATE_DONE);
    }
}
