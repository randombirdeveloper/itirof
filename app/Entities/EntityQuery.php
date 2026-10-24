<?php

declare(strict_types=1);

namespace App\Entities;

use App\Contracts\ConnectionInterface;
use App\Database\QueryBuilder;
use App\Enums\SortDirection;
use App\Enums\SqlOperator;
use BackedEnum;

final class EntityQuery
{
    private QueryBuilder $builder;
    private array $eagerRelations = [];
    private bool $includeTrashed = false;

    public function __construct(
        private readonly string $entityClass,
        private readonly ConnectionInterface $connection,
    ) {
        $table = is_subclass_of($entityClass, BaseEntity::class) ? $entityClass::tableName() : '';
        $this->builder = $this->connection->table($table);
    }

    public function with(array $relations): self
    {
        foreach ($relations as $relation) {
            $name = $relation instanceof BackedEnum ? (string) $relation->value : (is_string($relation) ? $relation : '');
            if ($name !== '' && !in_array($name, $this->eagerRelations, true)) {
                $this->eagerRelations[] = $name;
            }
        }

        return $this;
    }

    public function withTrashed(): self
    {
        $this->includeTrashed = true;

        return $this;
    }

    public function where(BackedEnum|string $column, mixed $value, SqlOperator $operator = SqlOperator::EQ): self
    {
        $this->builder->where($column, $value, $operator);

        return $this;
    }

    public function whereIn(BackedEnum|string $column, array $values): self
    {
        $this->builder->whereIn($column, $values);

        return $this;
    }

    public function orderBy(BackedEnum|string $column, SortDirection $direction = SortDirection::ASC): self
    {
        $this->builder->orderBy($column, $direction);

        return $this;
    }

    public function find(int $id): ?BaseEntity
    {
        return $this->where('id', $id)->first();
    }

    public function first(): ?BaseEntity
    {
        $this->applySoftDeleteFilter();
        $row = $this->builder->first();
        if ($row === null) {
            return null;
        }

        $entity = $this->hydrateOne($row);
        $this->eagerLoadRelations([$entity]);

        return $entity;
    }

    public function findAll(): EntityCollection
    {
        $this->applySoftDeleteFilter();
        $rows = $this->builder->get();
        $models = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $models[] = $this->hydrateOne($row);
            }
        }

        $this->eagerLoadRelations($models);

        return new EntityCollection($models);
    }

    public function findBy(BackedEnum|string $column, mixed $value): EntityCollection
    {
        return $this->where($column, $value)->findAll();
    }

    public function count(): int
    {
        $this->applySoftDeleteFilter();

        return $this->builder->count();
    }

    public function paginate(int $perPage = 15, int $page = 1): array
    {
        $safePerPage = max(1, min(100, $perPage));
        $safePage = max(1, $page);
        $total = $this->count();

        $this->builder->limit($safePerPage)->offset(($safePage - 1) * $safePerPage);
        $items = $this->findAll();

        return [
            'items' => $items,
            'total' => $total,
            'per_page' => $safePerPage,
            'current_page' => $safePage,
            'last_page' => max(1, (int) ceil($total / $safePerPage)),
        ];
    }

    private function applySoftDeleteFilter(): void
    {
        if (!$this->includeTrashed && $this->entityClass::usesSoftDeletes()) {
            $this->builder->whereNull('deleted_at');
        }
    }

    private function hydrateOne(array $row): BaseEntity
    {
        $class = $this->entityClass;
        $entity = new $class();
        if (!$entity instanceof BaseEntity) {
            throw new \App\Exceptions\DatabaseException();
        }

        return $entity->hydrate($row);
    }

    private function eagerLoadRelations(array $models): void
    {
        if ($models === [] || $this->eagerRelations === []) {
            return;
        }

        $sample = $models[0] ?? null;
        if (!$sample instanceof BaseEntity) {
            return;
        }

        foreach ($this->eagerRelations as $relationName) {
            if (!is_string($relationName) || !method_exists($sample, $relationName)) {
                continue;
            }
            $relation = $sample->{$relationName}();
            if ($relation instanceof Relation) {
                $relation->eagerLoad($models, $relationName, $this->connection);
            }
        }
    }
}
