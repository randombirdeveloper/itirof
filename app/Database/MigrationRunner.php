<?php

declare(strict_types=1);

namespace App\Database;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\ConnectionInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\MigrationInterface;
use App\Enums\MigrationColumn;
use App\Enums\TableName;
use App\Repositories\MigrationRepository;
use DateTimeImmutable;
use DateTimeZone;

final readonly class MigrationRunner
{
    private SchemaBuilder $schema;
    private MigrationRepository $migrations;

    public function __construct(
        private ConnectionInterface $connection = new ConnectionManager(),
        ?SchemaBuilder $schema = null,
        private FileConfig $fileConfig = new FileConfig(),
        private FileLoaderInterface $fileLoader = new FileLoader(),
        ?MigrationRepository $migrations = null,
    ) {
        $this->schema = $schema ?? new SchemaBuilder($this->connection);
        $this->migrations = $migrations ?? new MigrationRepository($this->connection);
    }

    public function migrate(?string $directory = null): array
    {
        $this->ensureMigrationsTable();
        $targetDir = $directory ?? $this->fileConfig->path(FileConfig::MIGRATIONS);
        if (!is_dir($targetDir)) {
            return [];
        }

        $ran = $this->ranMigrations();
        $files = glob($targetDir . '/*.php');
        if (!is_array($files)) {
            return [];
        }
        sort($files);

        $executed = [];
        foreach ($files as $file) {
            $name = basename($file, '.php');
            if (in_array($name, $ran, true)) {
                continue;
            }
            $migration = $this->loadMigration($file);
            if ($migration instanceof MigrationInterface) {
                $migration->up($this->schema);
                $this->migrations->record(
                    $name,
                    (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM),
                );
                $executed[] = $name;
            }
        }

        return $executed;
    }

    public function rollback(?string $directory = null): array
    {
        $this->ensureMigrationsTable();
        $targetDir = $directory ?? $this->fileConfig->path(FileConfig::MIGRATIONS);
        if (!is_dir($targetDir)) {
            return [];
        }

        $ran = array_reverse($this->ranMigrations());
        $rolledBack = [];

        foreach ($ran as $name) {
            if (!is_string($name)) {
                continue;
            }
            $file = $targetDir . DIRECTORY_SEPARATOR . $name . '.php';
            if (!is_file($file)) {
                continue;
            }
            $migration = $this->loadMigration($file);
            if ($migration instanceof MigrationInterface) {
                $migration->down($this->schema);
                $this->migrations->deleteByName($name);
                $rolledBack[] = $name;
            }
        }

        return $rolledBack;
    }

    private function ensureMigrationsTable(): void
    {
        $this->schema->create(TableName::MIGRATIONS, static function (TableBlueprint $table): void {
            $table->id(MigrationColumn::ID);
            $table->string(MigrationColumn::MIGRATION, 190)->unique(MigrationColumn::MIGRATION);
            $table->string(MigrationColumn::RAN_AT, 40);
        });
    }

    private function ranMigrations(): array
    {
        return $this->migrations->getRanNamesOrdered();
    }

    private function loadMigration(string $path): ?MigrationInterface
    {
        $instance = $this->fileLoader->loadPhpValue($path);

        return $instance instanceof MigrationInterface ? $instance : null;
    }
}
