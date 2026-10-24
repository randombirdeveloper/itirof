<?php

declare(strict_types=1);

namespace App\Database;

use App\Contracts\ConnectionInterface;
use App\Enums\TableName;

final readonly class SchemaBuilder
{
    public function __construct(
        private ConnectionInterface $connection,
    ) {}

    public function create(TableName|string $table, callable $callback): void
    {
        $tableName = $this->sanitize($table instanceof TableName ? $table->value : $table);
        $blueprint = new TableBlueprint($this->connection->driver());
        $callback($blueprint);

        $engine = $this->connection->driver() === 'sqlite'
            ? ''
            : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $sql = 'CREATE TABLE IF NOT EXISTS ' . $tableName . ' (' . $blueprint->compileColumns() . ')' . $engine;
        $this->connection->execute($sql);
    }

    public function dropIfExists(TableName|string $table): void
    {
        $tableName = $this->sanitize($table instanceof TableName ? $table->value : $table);
        $this->connection->execute('DROP TABLE IF EXISTS ' . $tableName);
    }

    public function hasTable(TableName|string $table): bool
    {
        $tableName = $this->sanitize($table instanceof TableName ? $table->value : $table);
        if ($this->connection->driver() === 'sqlite') {
            $rows = $this->connection->select(
                'SELECT name FROM sqlite_master WHERE type = ? AND name = ?',
                ['table', $tableName],
            );

            return $rows !== [];
        }

        $rows = $this->connection->select(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$tableName],
        );

        return $rows !== [];
    }

    private function sanitize(string $name): string
    {
        return (string) preg_replace('/[^a-zA-Z0-9_]/', '', $name);
    }
}
