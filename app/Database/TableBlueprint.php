<?php

declare(strict_types=1);

namespace App\Database;

use BackedEnum;

final class TableBlueprint
{
    private array $definitions = [];
    private array $constraints = [];

    public function __construct(
        private readonly string $driver = 'sqlite',
    ) {}

    public function id(BackedEnum|string $column = 'id'): self
    {
        $name = $this->col($column);
        if ($this->driver === 'sqlite') {
            $this->definitions[] = $name . ' INTEGER PRIMARY KEY AUTOINCREMENT';
        } else {
            $this->definitions[] = $name . ' BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
        }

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
        $names = [];
        foreach ($columns as $column) {
            $col = $this->col($column);
            if ($col !== '') {
                $names[] = $col;
            }
        }
        if ($names !== []) {
            $this->constraints[] = 'UNIQUE (' . implode(', ', $names) . ')';
        }

        return $this;
    }

    public function timestamps(): self
    {
        $this->nullableString('created_at', 40);
        $this->nullableString('updated_at', 40);

        return $this;
    }

    public function softDeletes(): self
    {
        $this->nullableString('deleted_at', 40);

        return $this;
    }

    public function optimisticLock(): self
    {
        $this->int('version', 1);

        return $this;
    }

    public function compileColumns(): string
    {
        return implode(', ', array_filter(array_merge($this->definitions, $this->constraints), 'is_string'));
    }

    private function col(BackedEnum|string $column): string
    {
        $raw = $column instanceof BackedEnum ? (string) $column->value : $column;

        return (string) preg_replace('/[^a-zA-Z0-9_]/', '', $raw);
    }
}
