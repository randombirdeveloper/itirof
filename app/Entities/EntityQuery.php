<?php

declare(strict_types=1);

namespace App\Entities;

use App\Contracts\ConnectionInterface;
use App\Database\QueryBuilder;
use App\Enums\EntityMetadataColumn;
use App\Enums\SortDirection;
use App\Enums\SqlOperator;
use App\Exceptions\DatabaseException;
use BackedEnum;
use DateTimeImmutable;
use DateTimeZone;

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

    public function whereNull(BackedEnum|string $column): self
    {
        $this->builder->whereNull($column);

        return $this;
    }

    public function whereNotNull(BackedEnum|string $column): self
    {
        $this->builder->whereNotNull($column);

        return $this;
    }

    public function orderBy(BackedEnum|string $column, SortDirection $direction = SortDirection::ASC): self
    {
        $this->builder->orderBy($column, $direction);

        return $this;
    }

    public function groupBy(BackedEnum|string ...$columns): self
    {
        $this->builder->groupBy(...$columns);

        return $this;
    }

    public function limit(int $limit): self
    {
        $this->builder->limit($limit);

        return $this;
    }

    public function offset(int $offset): self
    {
        $this->builder->offset($offset);

        return $this;
    }

    public function find(int $id): ?BaseEntity
    {
        return $this->where(EntityMetadataColumn::ID, $id)->first();
    }

    public function first(): ?BaseEntity
    {
        $this->applySoftDeleteFilter();
        $row = $this->builder->first();
        if ($row === null) {
            return null;
        }

        $entity = $this->hydrateOne($row);
        $this->eagerLoadRelations([$entity], $this->eagerRelations);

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

        $this->eagerLoadRelations($models, $this->eagerRelations);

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

    public function countByGroup(BackedEnum|string $column): array
    {
        $this->applySoftDeleteFilter();

        return $this->builder->countByGroup($column);
    }

    public function insert(array $values): int
    {
        return $this->builder->insert($values);
    }

    public function update(array $values): int
    {
        $this->applySoftDeleteFilter();

        return $this->builder->update($values);
    }

    public function updateValues(array $values): int
    {
        return $this->update($values);
    }

    public function increment(BackedEnum|string $column, int $delta = 1): int
    {
        $this->applySoftDeleteFilter();

        return $this->builder->increment($column, $delta);
    }

    public function delete(): int
    {
        if (is_subclass_of($this->entityClass, BaseEntity::class) && $this->entityClass::usesSoftDeletes()) {
            $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);

            return $this->update([EntityMetadataColumn::DELETED_AT->value => $now]);
        }

        return $this->forceDelete();
    }

    public function forceDelete(): int
    {
        return $this->builder->delete();
    }

    public function paginate(int $perPage = 15, int $page = 1): array
    {
        $safePerPage = max(1, min(100, $perPage));
        $safePage = max(1, min(1_000_000, $page));
        $total = $this->count();
        $this->builder->limit($safePerPage)->offset(($safePage - 1) * $safePerPage);

        return [
            'items' => $this->findAll(),
            'total' => $total,
            'per_page' => $safePerPage,
            'current_page' => $safePage,
            'last_page' => max(1, (int) ceil($total / $safePerPage)),
        ];
    }

    public function cursorPaginate(int $limit = 10, ?int $cursorId = null, SortDirection $direction = SortDirection::DESC): array
    {
        $safeLimit = max(1, min(100, $limit));
        if ($cursorId !== null && $cursorId > 0) {
            $this->builder->where(EntityMetadataColumn::ID, $cursorId, $direction === SortDirection::DESC ? SqlOperator::LT : SqlOperator::GT);
        }
        $this->builder->orderBy(EntityMetadataColumn::ID, $direction)->limit($safeLimit + 1);
        $fetched = $this->findAll()->all();
        $hasMore = count($fetched) > $safeLimit;
        $slice = array_slice($fetched, 0, $safeLimit);
        $last = $slice !== [] ? end($slice) : null;

        return [
            'items' => new EntityCollection($slice),
            'next_cursor' => $hasMore && $last instanceof BaseEntity ? $last->id() : null,
            'has_more' => $hasMore,
            'per_page' => $safeLimit,
        ];
    }

    private bool $softDeleteApplied = false;

    private function applySoftDeleteFilter(): void
    {
        if (!$this->softDeleteApplied && !$this->includeTrashed && is_subclass_of($this->entityClass, BaseEntity::class) && $this->entityClass::usesSoftDeletes()) {
            $this->builder->whereNull(EntityMetadataColumn::DELETED_AT);
            $this->softDeleteApplied = true;
        }
    }

    private function hydrateOne(array $row): BaseEntity
    {
        $class = $this->entityClass;
        $entity = new $class();
        !$entity instanceof BaseEntity && throw new DatabaseException();

        return $entity->hydrate($row);
    }

    private function eagerLoadRelations(array $models, array $relations): void
    {
        $sample = $models[0] ?? null;
        if ($relations === [] || !$sample instanceof BaseEntity) {
            return;
        }
        $loadedRoots = [];
        $nestedByRoot = [];
        foreach ($relations as $relationPath) {
            if (!is_string($relationPath) || $relationPath === '') {
                continue;
            }
            $parts = explode('.', $relationPath, 2);
            $root = $parts[0];
            if (!in_array($root, $loadedRoots, true) && $sample->isSafeRelationMethod($root)) {
                $relation = $sample->{$root}();
                if ($relation instanceof Relation) {
                    $relation->eagerLoad($models, $root, $this->connection);
                    $loadedRoots[] = $root;
                }
            }
            if (isset($parts[1]) && $parts[1] !== '') {
                $nestedByRoot[$root][] = $parts[1];
            }
        }
        foreach ($nestedByRoot as $root => $nestedPaths) {
            $children = [];
            foreach ($models as $model) {
                if (!$model instanceof BaseEntity) {
                    continue;
                }
                $relVal = $model->relation($root);
                if ($relVal instanceof BaseEntity) {
                    $children[] = $relVal;
                } elseif ($relVal instanceof EntityCollection) {
                    foreach ($relVal->all() as $child) {
                        $child instanceof BaseEntity && ($children[] = $child);
                    }
                }
            }
            $children !== [] && $this->eagerLoadRelations($children, $nestedPaths);
        }
    }
}
