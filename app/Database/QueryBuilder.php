<?php

declare(strict_types=1);

namespace App\Database;

use App\Contracts\ConnectionInterface;
use App\Enums\SortDirection;
use App\Enums\SqlOperator;
use BackedEnum;

final class QueryBuilder
{
    private string $tableName;
    private array $columns = ['*'];
    private array $wheres = [];
    private array $groups = [];
    private array $orders = [];
    private ?int $limitValue = null;
    private ?int $offsetValue = null;

    public function __construct(
        private readonly ConnectionInterface $connection,
        BackedEnum|string $table,
    ) {
        $raw = $table instanceof BackedEnum ? (string) $table->value : $table;
        $this->tableName = (string) preg_replace('/[^a-zA-Z0-9_.]/', '', $raw);
    }

    public function select(BackedEnum|string ...$columns): self
    {
        if ($columns === []) {
            $this->columns = ['*'];

            return $this;
        }

        $sanitized = [];
        foreach ($columns as $col) {
            $name = $col instanceof BackedEnum ? (string) $col->value : $col;
            $sanitized[] = $name === '*' ? '*' : $this->sanitizeIdentifier($name);
        }
        $this->columns = $sanitized;

        return $this;
    }

    public function where(BackedEnum|string $column, mixed $value, SqlOperator $operator = SqlOperator::EQ): self
    {
        $normalizedVal = $value instanceof BackedEnum ? $value->value : $value;
        $this->wheres[] = ['type' => 'basic', 'column' => $this->normalizeCol($column), 'operator' => $operator, 'value' => $normalizedVal];

        return $this;
    }

    public function whereCurrentDatabase(BackedEnum|string $column): self
    {
        $this->wheres[] = ['type' => 'current_db', 'column' => $this->normalizeCol($column)];

        return $this;
    }

    public function whereIn(BackedEnum|string $column, array $values): self
    {
        $normalized = array_map(static fn(mixed $v): mixed => $v instanceof BackedEnum ? $v->value : $v, $values);
        $this->wheres[] = ['type' => 'in', 'column' => $this->normalizeCol($column), 'values' => $normalized];

        return $this;
    }

    public function whereNull(BackedEnum|string $column): self
    {
        $this->wheres[] = ['type' => 'null', 'column' => $this->normalizeCol($column), 'operator' => SqlOperator::IS_NULL];

        return $this;
    }

    public function whereNotNull(BackedEnum|string $column): self
    {
        $this->wheres[] = ['type' => 'null', 'column' => $this->normalizeCol($column), 'operator' => SqlOperator::IS_NOT_NULL];

        return $this;
    }

    public function groupBy(BackedEnum|string ...$columns): self
    {
        foreach ($columns as $col) {
            $sanitized = $this->normalizeCol($col);
            if ($sanitized !== '' && !in_array($sanitized, $this->groups, true)) {
                $this->groups[] = $sanitized;
            }
        }

        return $this;
    }

    public function orderBy(BackedEnum|string $column, SortDirection $direction = SortDirection::ASC): self
    {
        $this->orders[] = $this->normalizeCol($column) . ' ' . $direction->value;

        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limitValue = max(0, $limit);

        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offsetValue = max(0, $offset);

        return $this;
    }

    public function get(): array
    {
        $selectCols = implode(', ', array_filter($this->columns, 'is_string'));
        $sql = 'SELECT ' . $selectCols . ' FROM ' . $this->tableName . $this->compileWhereSql();

        if ($this->groups !== []) {
            $sql .= ' GROUP BY ' . implode(', ', array_filter($this->groups, 'is_string'));
        }
        if ($this->orders !== []) {
            $sql .= ' ORDER BY ' . implode(', ', array_filter($this->orders, 'is_string'));
        }
        if ($this->limitValue !== null) {
            $sql .= ' LIMIT ' . $this->limitValue;
        }
        if ($this->offsetValue !== null) {
            $sql .= ' OFFSET ' . $this->offsetValue;
        }

        return $this->connection->select($sql, $this->compileWhereBindings());
    }

    public function first(): ?array
    {
        $rows = (clone $this)->limit(1)->get();
        $first = $rows[0] ?? null;

        return is_array($first) ? $first : null;
    }

    public function count(): int
    {
        $sql = 'SELECT COUNT(*) AS aggregate_count FROM ' . $this->tableName . $this->compileWhereSql();
        $rows = $this->connection->select($sql, $this->compileWhereBindings());
        $first = $rows[0] ?? null;

        return is_array($first) && is_numeric($first['aggregate_count'] ?? null)
            ? (int) $first['aggregate_count']
            : 0;
    }

    public function countByGroup(BackedEnum|string $column): array
    {
        $colName = $this->normalizeCol($column);
        $sql = 'SELECT ' . $colName . ' AS group_key, COUNT(*) AS aggregate_count FROM '
            . $this->tableName . $this->compileWhereSql() . ' GROUP BY ' . $colName;
        $rows = $this->connection->select($sql, $this->compileWhereBindings());
        $counts = [];
        foreach ($rows as $row) {
            $rawKey = is_array($row) ? ($row['group_key'] ?? null) : null;
            if (is_int($rawKey) || is_string($rawKey)) {
                $key = is_numeric($rawKey) ? (int) $rawKey : $rawKey;
                $counts[$key] = is_numeric($row['aggregate_count'] ?? null) ? (int) $row['aggregate_count'] : 0;
            }
        }

        return $counts;
    }

    public function insert(array $values): int
    {
        $cols = [];
        $placeholders = [];
        $bindings = [];

        foreach ($values as $column => $value) {
            if (!is_string($column)) {
                continue;
            }
            $cols[] = $this->sanitizeIdentifier($column);
            $placeholders[] = '?';
            $bindings[] = $value instanceof BackedEnum ? $value->value : $value;
        }

        $sql = 'INSERT INTO ' . $this->tableName
            . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';

        $this->connection->execute($sql, $bindings);

        return $this->connection->lastInsertId();
    }

    public function update(array $values): int
    {
        $sets = [];
        $bindings = [];

        foreach ($values as $column => $value) {
            if (!is_string($column)) {
                continue;
            }
            $sets[] = $this->sanitizeIdentifier($column) . ' = ?';
            $bindings[] = $value instanceof BackedEnum ? $value->value : $value;
        }

        $sql = 'UPDATE ' . $this->tableName . ' SET ' . implode(', ', $sets) . $this->compileWhereSql();

        return $this->connection->execute($sql, array_merge($bindings, $this->compileWhereBindings()));
    }

    public function delete(): int
    {
        $sql = 'DELETE FROM ' . $this->tableName . $this->compileWhereSql();

        return $this->connection->execute($sql, $this->compileWhereBindings());
    }

    private function compileWhereSql(): string
    {
        if ($this->wheres === []) {
            return '';
        }

        $clauses = [];
        foreach ($this->wheres as $where) {
            if (!is_array($where)) {
                continue;
            }
            $type = $where['type'] ?? '';
            $col = is_string($where['column'] ?? null) ? $where['column'] : '';

            if ($type === 'current_db') {
                $clauses[] = $col . ' = DATABASE()';
                continue;
            }
            if ($type === 'null' && isset($where['operator']) && $where['operator'] instanceof SqlOperator) {
                $clauses[] = $col . ' ' . $where['operator']->value;
                continue;
            }
            if ($type === 'in') {
                $vals = is_array($where['values'] ?? null) ? $where['values'] : [];
                $clauses[] = $vals === [] ? '1 = 0' : $col . ' IN (' . implode(', ', array_fill(0, count($vals), '?')) . ')';
                continue;
            }

            $op = isset($where['operator']) && $where['operator'] instanceof SqlOperator ? $where['operator']->value : SqlOperator::EQ->value;
            $clauses[] = $col . ' ' . $op . ' ?';
        }

        return $clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '';
    }

    private function compileWhereBindings(): array
    {
        $bindings = [];
        foreach ($this->wheres as $where) {
            if (!is_array($where)) {
                continue;
            }
            $type = $where['type'] ?? '';
            if ($type === 'null' || $type === 'current_db') {
                continue;
            }
            if ($type === 'in') {
                foreach (is_array($where['values'] ?? null) ? $where['values'] : [] as $v) {
                    $bindings[] = $v;
                }
                continue;
            }
            $bindings[] = $where['value'] ?? null;
        }

        return $bindings;
    }

    private function normalizeCol(BackedEnum|string $column): string
    {
        return $this->sanitizeIdentifier($column instanceof BackedEnum ? (string) $column->value : $column);
    }

    private function sanitizeIdentifier(string $identifier): string
    {
        return (string) preg_replace('/[^a-zA-Z0-9_]/', '', $identifier);
    }
}
