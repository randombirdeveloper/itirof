<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Config\FileConfig;
use App\Contracts\CommandInterface;
use App\Contracts\TranslatorInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Database\SchemaBuilder;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\I18n\Translator;

final readonly class MigrateRollbackCommand implements CommandInterface
{
    public function __construct(
        private ?MigrationRunner $runner = null,
        private FileConfig $fileConfig = new FileConfig(),
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function name(): CommandName
    {
        return CommandName::MIGRATE_ROLLBACK;
    }

    public function execute(array $arguments = []): string
    {
        $conn = new ConnectionManager();
        $runner = $this->runner ?? new MigrationRunner($conn, new SchemaBuilder($conn));
        $runner->rollback($this->fileConfig->path(FileConfig::MIGRATIONS));

        return $this->translator->get(LangKey::CLI_ROLLBACK_DONE);
    }
}
