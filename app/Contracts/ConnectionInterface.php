<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Database\QueryBuilder;
use App\Enums\TableName;

interface ConnectionInterface
{
    public function driver(): string;

    public function select(string $statement, array $bindings = []): array;

    public function execute(string $statement, array $bindings = []): int;

    public function lastInsertId(): int;

    public function transaction(callable $callback): mixed;

    public function queryCount(): int;

    public function resetQueryCount(): void;

    public function table(TableName|string $table): QueryBuilder;
}
