<?php

declare(strict_types=1);

namespace App\Entities;

use ArrayIterator;
use BackedEnum;
use Countable;
use IteratorAggregate;
use Traversable;

final class EntityCollection implements Countable, IteratorAggregate
{
    private array $items = [];

    public function __construct(array $items = [])
    {
        foreach ($items as $item) {
            if ($item instanceof BaseEntity) {
                $this->items[] = $item;
            }
        }
    }

    public function all(): array
    {
        return $this->items;
    }

    public function first(): ?BaseEntity
    {
        $first = $this->items[0] ?? null;

        return $first instanceof BaseEntity ? $first : null;
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function map(callable $callback): array
    {
        return array_map($callback, $this->items);
    }

    public function pluck(BackedEnum|string $column): array
    {
        $values = [];
        foreach ($this->items as $item) {
            if ($item instanceof BaseEntity) {
                $values[] = $item->get($column);
            }
        }

        return $values;
    }

    public function toArray(): array
    {
        $result = [];
        foreach ($this->items as $item) {
            if ($item instanceof BaseEntity) {
                $result[] = $item->toArray();
            }
        }

        return $result;
    }

    public function slice(int $offset, ?int $length = null): self
    {
        return new self(array_slice($this->items, $offset, $length));
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
