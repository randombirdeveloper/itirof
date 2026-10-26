<?php

declare(strict_types=1);

namespace App\Database;

use App\Contracts\ConnectionInterface;
use App\Contracts\SiteContextInterface;
use BackedEnum;

final readonly class SchemaBuilder
{
    public function __construct(
        private ConnectionInterface $connection = new ConnectionManager(),
        private ?SiteContextInterface $siteContext = null,
    ) {}

    public function create(BackedEnum|string $table, ?callable $callback = null): TableBlueprint
    {
        $tableName = $this->resolveTableName($table);
        $blueprint = new TableBlueprint(
            $this->connection->driver(),
            $tableName,
            function (TableBlueprint $bp) use ($tableName): void {
                $this->executeCreate($tableName, $bp);
            },
            fn(BackedEnum|string $ref): string => $this->resolveTableName($ref),
        );

        if ($callback !== null) {
            $callback($blueprint);
            $blueprint->build();
        }

        return $blueprint;
    }

    public function dropIfExists(BackedEnum|string $table): void
    {
        $tableName = $this->resolveTableName($table);
        $this->connection->execute('DROP TABLE IF EXISTS ' . $tableName);
    }

    public function hasTable(BackedEnum|string $table): bool
    {
        $tableName = $this->resolveTableName($table);
        if ($this->connection->driver() === 'sqlite') {
            return $this->connection->table('sqlite_master')
                ->select('name')
                ->where('type', 'table')
                ->where('name', $tableName)
                ->first() !== null;
        }

        return $this->connection->table('information_schema.TABLES')
            ->select('TABLE_NAME')
            ->whereCurrentDatabase('TABLE_SCHEMA')
            ->where('TABLE_NAME', $tableName)
            ->first() !== null;
    }

    private function executeCreate(string $tableName, TableBlueprint $blueprint): void
    {
        $engine = $this->connection->driver() === 'sqlite'
            ? ''
            : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $sql = 'CREATE TABLE IF NOT EXISTS ' . $tableName . ' (' . $blueprint->compileColumns() . ')' . $engine;
        $this->connection->execute($sql);

        foreach ($blueprint->compileIndexStatements($tableName) as $indexSql) {
            if (is_string($indexSql) && $indexSql !== '') {
                $this->connection->execute($indexSql);
            }
        }
    }

    private function resolveTableName(BackedEnum|string $table): string
    {
        $raw = $table instanceof BackedEnum ? (string) $table->value : $table;
        $ctx = $this->siteContext ?? ($this->connection instanceof ConnectionManager ? $this->connection->siteContext() : null);
        $prefixed = $ctx !== null ? $ctx->prefixTable($raw) : $raw;

        return $this->sanitize($prefixed);
    }

    private function sanitize(string $name): string
    {
        return (string) preg_replace('/[^a-zA-Z0-9_]/', '', $name);
    }
}
