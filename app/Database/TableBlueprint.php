<?php

declare(strict_types=1);

namespace App\Database;

use App\Enums\EntityMetadataColumn;
use BackedEnum;
use Closure;

final class TableBlueprint
{
    private array $definitions = [];
    private array $constraints = [];
    private array $indexes = [];
    private bool $built = false;

    public function __construct(
        private readonly string $driver = 'sqlite',
        private readonly string $tableName = '',
        private readonly ?Closure $builderCallback = null,
        private readonly ?Closure $tableResolver = null,
    ) {}

    public function id(BackedEnum|string $column = EntityMetadataColumn::ID): self
    {
        $name = $this->col($column);
        if ($this->driver === 'sqlite') {
            $this->definitions[] = $name . ' INTEGER PRIMARY KEY AUTOINCREMENT';
        } else {
            $this->definitions[] = $name . ' BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
        }

        return $this;
    }

    public function foreignId(BackedEnum|string $column, bool $nullable = false): self
    {
        $type = $this->driver === 'sqlite' ? 'INTEGER' : 'BIGINT UNSIGNED';
        $nullSql = $nullable ? 'NULL' : 'NOT NULL';
        $this->definitions[] = $this->col($column) . ' ' . $type . ' ' . $nullSql;

        return $this;
    }

    public function string(BackedEnum|string $column, int $length = 255): self
    {
        $this->definitions[] = $this->col($column) . ' VARCHAR(' . $length . ') NOT NULL';

        return $this;
    }

    public function nullableString(BackedEnum|string $column, int $length = 255): self
    {
        $this->definitions[] = $this->col($column) . ' VARCHAR(' . $length . ') NULL';

        return $this;
    }

    public function int(BackedEnum|string $column, int $default = 0): self
    {
        $this->definitions[] = $this->col($column) . ' INT NOT NULL DEFAULT ' . $default;

        return $this;
    }

    public function nullableInt(BackedEnum|string $column): self
    {
        $this->definitions[] = $this->col($column) . ' INT NULL';

        return $this;
    }

    public function boolean(BackedEnum|string $column, bool $default = false): self
    {
        $type = $this->driver === 'sqlite' ? 'INTEGER' : 'TINYINT(1)';
        $val = $default ? 1 : 0;
        $this->definitions[] = $this->col($column) . ' ' . $type . ' NOT NULL DEFAULT ' . $val;

        return $this;
    }

    public function text(BackedEnum|string $column): self
    {
        $this->definitions[] = $this->col($column) . ' TEXT NOT NULL';

        return $this;
    }

    public function longText(BackedEnum|string $column, bool $nullable = false): self
    {
        $type = $this->driver === 'sqlite' ? 'TEXT' : 'LONGTEXT';
        $nullSql = $nullable ? 'NULL' : 'NOT NULL';
        $this->definitions[] = $this->col($column) . ' ' . $type . ' ' . $nullSql;

        return $this;
    }

    public function unique(BackedEnum|string ...$columns): self
    {
        $names = array_filter($this->sanitizeColumnList($columns), 'is_string');
        if ($names !== []) {
            $this->constraints[] = 'UNIQUE (' . implode(', ', $names) . ')';
        }

        return $this;
    }

    public function index(BackedEnum|string ...$columns): self
    {
        $names = array_filter($this->sanitizeColumnList($columns), 'is_string');
        if ($names === []) {
            return $this;
        }
        $idxName = 'idx_' . ($this->tableName !== '' ? $this->tableName . '_' : '') . implode('_', $names);
        if ($this->driver === 'sqlite') {
            $this->indexes[] = [
                'name' => substr($idxName, 0, 60),
                'columns' => $names,
            ];
        } else {
            $this->constraints[] = 'INDEX ' . substr($idxName, 0, 60) . ' (' . implode(', ', $names) . ')';
        }

        return $this;
    }

    public function foreign(
        BackedEnum|string $column,
        BackedEnum|string $refTable,
        BackedEnum|string $refColumn = EntityMetadataColumn::ID,
        string $onDelete = 'CASCADE',
    ): self {
        $colName = $this->col($column);
        $resolvedRef = $this->tableResolver !== null ? ($this->tableResolver)($refTable) : null;
        $targetTable = is_string($resolvedRef) && $resolvedRef !== '' ? $this->col($resolvedRef) : $this->col($refTable);
        $targetCol = $this->col($refColumn);
        $allowedActions = ['CASCADE', 'SET NULL', 'RESTRICT', 'NO ACTION'];
        $upperAction = strtoupper(trim($onDelete));
        $action = in_array($upperAction, $allowedActions, true) ? $upperAction : 'CASCADE';

        if ($colName !== '' && $targetTable !== '' && $targetCol !== '') {
            $this->constraints[] = 'FOREIGN KEY (' . $colName . ') REFERENCES ' . $targetTable . '(' . $targetCol . ') ON DELETE ' . $action;
        }

        return $this;
    }

    public function timestamps(): self
    {
        $this->nullableString(EntityMetadataColumn::CREATED_AT, 40);
        $this->nullableString(EntityMetadataColumn::UPDATED_AT, 40);

        return $this;
    }

    public function softDeletes(): self
    {
        $this->nullableString(EntityMetadataColumn::DELETED_AT, 40);

        return $this;
    }

    public function optimisticLock(): self
    {
        $this->int(EntityMetadataColumn::VERSION, 1);

        return $this;
    }

    public function build(): void
    {
        if ($this->built || $this->builderCallback === null) {
            return;
        }
        $this->built = true;
        ($this->builderCallback)($this);
    }

    public function compileColumns(): string
    {
        return implode(', ', array_filter(array_merge($this->definitions, $this->constraints), 'is_string'));
    }

    public function compileIndexStatements(string $tableName): array
    {
        $table = $this->col($tableName);
        if ($table === '' || $this->indexes === []) {
            return [];
        }
        $statements = [];
        foreach ($this->indexes as $idx) {
            if (!is_array($idx)) {
                continue;
            }
            $name = is_string($idx['name'] ?? null) ? $idx['name'] : '';
            $cols = is_array($idx['columns'] ?? null) ? array_filter($idx['columns'], 'is_string') : [];
            if ($name !== '' && $cols !== []) {
                $statements[] = 'CREATE INDEX IF NOT EXISTS ' . $name . ' ON ' . $table . ' (' . implode(', ', $cols) . ')';
            }
        }

        return $statements;
    }

    private function sanitizeColumnList(array $columns): array
    {
        $names = [];
        foreach ($columns as $column) {
            if ($column instanceof BackedEnum || is_string($column)) {
                $col = $this->col($column);
                if ($col !== '') {
                    $names[] = $col;
                }
            }
        }

        return $names;
    }

    private function col(BackedEnum|string $column): string
    {
        $raw = $column instanceof BackedEnum ? (string) $column->value : $column;

        return (string) preg_replace('/[^a-zA-Z0-9_]/', '', $raw);
    }
}
