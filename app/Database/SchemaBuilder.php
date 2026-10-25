<?php

declare(strict_types=1);

namespace App\Database;

use App\Contracts\ConnectionInterface;
use BackedEnum;

final readonly class SchemaBuilder
{
    public function __construct(
        private ConnectionInterface $connection = new ConnectionManager(),
    ) {}

    public function create(BackedEnum|string $table, ?callable $callback = null): TableBlueprint
    {
        $tableName = $this->sanitize($table instanceof BackedEnum ? (string) $table->value : $table);
        $blueprint = new TableBlueprint(
            $this->connection->driver(),
            $tableName,
            function (TableBlueprint $bp) use ($tableName): void {
                $this->executeCreate($tableName, $bp);
            },
        );

        if ($callback !== null) {
            $callback($blueprint);
            $blueprint->build();
        }

        return $blueprint;
    }

    public function dropIfExists(BackedEnum|string $table): void
    {
        $tableName = $this->sanitize($table instanceof BackedEnum ? (string) $table->value : $table);
        $this->connection->execute('DROP TABLE IF EXISTS ' . $tableName);
    }

    public function hasTable(BackedEnum|string $table): bool
    {
        $tableName = $this->sanitize($table instanceof BackedEnum ? (string) $table->value : $table);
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

    private function sanitize(string $name): string
    {
        return (string) preg_replace('/[^a-zA-Z0-9_]/', '', $name);
    }
}
