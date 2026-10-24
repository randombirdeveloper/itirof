<?php

declare(strict_types=1);

namespace App\Database;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\ConnectionInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\MigrationInterface;
use App\Enums\SortDirection;
use App\Enums\TableName;
use DateTimeImmutable;
use DateTimeZone;

final readonly class MigrationRunner
{
    public function __construct(
        private ConnectionInterface $connection,
        private SchemaBuilder $schema,
        private FileConfig $fileConfig = new FileConfig(),
        private FileLoaderInterface $fileLoader = new FileLoader(),
    ) {}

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
                $this->connection->table(TableName::MIGRATIONS)->insert([
                    'migration' => $name,
                    'ran_at' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM),
                ]);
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
                $this->connection->table(TableName::MIGRATIONS)->where('migration', $name)->delete();
                $rolledBack[] = $name;
            }
        }

        return $rolledBack;
    }

    private function ensureMigrationsTable(): void
    {
        $this->schema->create(TableName::MIGRATIONS, static function (TableBlueprint $table): void {
            $table->id();
            $table->string('migration', 190)->unique('migration');
            $table->string('ran_at', 40);
        });
    }

    private function ranMigrations(): array
    {
        $rows = $this->connection->table(TableName::MIGRATIONS)
            ->orderBy('id', SortDirection::ASC)
            ->get();

        $names = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['migration']) && is_string($row['migration'])) {
                $names[] = $row['migration'];
            }
        }

        return $names;
    }

    private function loadMigration(string $path): ?MigrationInterface
    {
        $instance = $this->fileLoader->loadPhpValue($path);

        return $instance instanceof MigrationInterface ? $instance : null;
    }
}
