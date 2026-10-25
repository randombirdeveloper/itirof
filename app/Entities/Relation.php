<?php

declare(strict_types=1);

namespace App\Entities;

use App\Contracts\ConnectionInterface;
use App\Enums\EntityMetadataColumn;
use App\Enums\RelationType;
use BackedEnum;

final readonly class Relation
{
    public string $foreignKeyName;
    public string $localKeyName;
    public string $pivotEntityClass;
    public string $relatedPivotKeyName;

    public function __construct(
        public RelationType $type,
        public BaseEntity $parent,
        public string $relatedClass,
        BackedEnum|string $foreignKey,
        BackedEnum|string $localKey = EntityMetadataColumn::ID,
        string $pivotEntityClass = '',
        BackedEnum|string $relatedPivotKey = '',
    ) {
        $this->foreignKeyName = $foreignKey instanceof BackedEnum ? (string) $foreignKey->value : $foreignKey;
        $this->localKeyName = $localKey instanceof BackedEnum ? (string) $localKey->value : $localKey;
        $this->pivotEntityClass = $pivotEntityClass;
        $this->relatedPivotKeyName = $relatedPivotKey instanceof BackedEnum ? (string) $relatedPivotKey->value : $relatedPivotKey;
    }

    public function getResults(ConnectionInterface $connection): BaseEntity|EntityCollection|null
    {
        $localVal = $this->parent->get($this->localKeyName);
        if ($localVal === null) {
            return $this->type === RelationType::HAS_ONE || $this->type === RelationType::BELONGS_TO
                ? null
                : new EntityCollection();
        }

        $query = new EntityQuery($this->relatedClass, $connection);

        return match ($this->type) {
            RelationType::HAS_ONE => $query->where($this->foreignKeyName, $localVal)->first(),
            RelationType::HAS_MANY => $query->where($this->foreignKeyName, $localVal)->findAll(),
            RelationType::BELONGS_TO => $query->where($this->localKeyName, $this->parent->get($this->foreignKeyName))->first(),
            RelationType::BELONGS_TO_MANY => $this->loadBelongsToManySingle($connection, $localVal),
        };
    }

    public function eagerLoad(array $models, string $relationName, ConnectionInterface $connection): void
    {
        if ($models === []) {
            return;
        }

        if ($this->type === RelationType::BELONGS_TO_MANY) {
            $this->eagerLoadBelongsToMany($models, $relationName, $connection);

            return;
        }

        if ($this->type === RelationType::BELONGS_TO) {
            $this->eagerLoadBelongsTo($models, $relationName, $connection);

            return;
        }

        $keys = [];
        foreach ($models as $model) {
            if ($model instanceof BaseEntity) {
                $val = $model->get($this->localKeyName);
                if (is_int($val) || is_string($val)) {
                    $keys[] = $val;
                }
            }
        }

        if ($keys === []) {
            return;
        }

        $relatedModels = (new EntityQuery($this->relatedClass, $connection))
            ->whereIn($this->foreignKeyName, array_values(array_unique($keys)))
            ->findAll()
            ->all();

        $grouped = [];
        foreach ($relatedModels as $related) {
            if ($related instanceof BaseEntity) {
                $fk = $related->get($this->foreignKeyName);
                if (is_int($fk) || is_string($fk)) {
                    $grouped[$fk][] = $related;
                }
            }
        }

        foreach ($models as $model) {
            if (!$model instanceof BaseEntity) {
                continue;
            }
            $localVal = $model->get($this->localKeyName);
            $matches = (is_int($localVal) || is_string($localVal)) ? ($grouped[$localVal] ?? []) : [];
            if ($this->type === RelationType::HAS_ONE) {
                $model->setLoadedRelation($relationName, $matches[0] ?? null);
            } else {
                $model->setLoadedRelation($relationName, new EntityCollection($matches));
            }
        }
    }

    private function loadBelongsToManySingle(ConnectionInterface $connection, mixed $localVal): EntityCollection
    {
        $pivots = (new EntityQuery($this->pivotEntityClass, $connection))
            ->where($this->foreignKeyName, $localVal)
            ->findAll();

        $relatedIds = [];
        foreach ($pivots as $pivot) {
            if ($pivot instanceof BaseEntity) {
                $rId = $pivot->get($this->relatedPivotKeyName);
                if (is_int($rId) || is_string($rId)) {
                    $relatedIds[] = $rId;
                }
            }
        }

        if ($relatedIds === []) {
            return new EntityCollection();
        }

        return (new EntityQuery($this->relatedClass, $connection))
            ->whereIn($this->localKeyName, $relatedIds)
            ->findAll();
    }

    private function eagerLoadBelongsTo(array $models, string $relationName, ConnectionInterface $connection): void
    {
        $foreignIds = [];
        foreach ($models as $model) {
            if ($model instanceof BaseEntity) {
                $fk = $model->get($this->foreignKeyName);
                if (is_int($fk) || is_string($fk)) {
                    $foreignIds[] = $fk;
                }
            }
        }

        $byId = [];
        if ($foreignIds !== []) {
            $related = (new EntityQuery($this->relatedClass, $connection))
                ->whereIn($this->localKeyName, array_values(array_unique($foreignIds)))
                ->findAll()
                ->all();
            foreach ($related as $item) {
                if ($item instanceof BaseEntity) {
                    $id = $item->get($this->localKeyName);
                    if (is_int($id) || is_string($id)) {
                        $byId[$id] = $item;
                    }
                }
            }
        }

        foreach ($models as $model) {
            if ($model instanceof BaseEntity) {
                $fk = $model->get($this->foreignKeyName);
                $matched = (is_int($fk) || is_string($fk)) ? ($byId[$fk] ?? null) : null;
                $model->setLoadedRelation($relationName, $matched);
            }
        }
    }

    private function eagerLoadBelongsToMany(array $models, string $relationName, ConnectionInterface $connection): void
    {
        $parentIds = [];
        foreach ($models as $model) {
            if ($model instanceof BaseEntity) {
                $id = $model->get($this->localKeyName);
                if (is_int($id) || is_string($id)) {
                    $parentIds[] = $id;
                }
            }
        }

        if ($parentIds === []) {
            return;
        }

        $pivots = (new EntityQuery($this->pivotEntityClass, $connection))
            ->whereIn($this->foreignKeyName, array_values(array_unique($parentIds)))
            ->findAll();

        $relatedIds = [];
        $pivotMap = [];
        foreach ($pivots as $pivot) {
            if (!$pivot instanceof BaseEntity) {
                continue;
            }
            $pId = $pivot->get($this->foreignKeyName);
            $rId = $pivot->get($this->relatedPivotKeyName);
            if ((is_int($pId) || is_string($pId)) && (is_int($rId) || is_string($rId))) {
                $relatedIds[] = $rId;
                $pivotMap[(string) $pId][] = (string) $rId;
            }
        }

        $relatedById = [];
        if ($relatedIds !== []) {
            $relatedModels = (new EntityQuery($this->relatedClass, $connection))
                ->whereIn($this->localKeyName, array_values(array_unique($relatedIds)))
                ->findAll()
                ->all();

            foreach ($relatedModels as $rel) {
                if ($rel instanceof BaseEntity) {
                    $id = $rel->get($this->localKeyName);
                    if (is_int($id) || is_string($id)) {
                        $relatedById[(string) $id] = $rel;
                    }
                }
            }
        }

        foreach ($models as $model) {
            if (!$model instanceof BaseEntity) {
                continue;
            }
            $pId = $model->get($this->localKeyName);
            $rIds = (is_int($pId) || is_string($pId)) ? ($pivotMap[(string) $pId] ?? []) : [];
            $items = [];
            foreach ($rIds as $rId) {
                if (isset($relatedById[$rId])) {
                    $items[] = $relatedById[$rId];
                }
            }
            $model->setLoadedRelation($relationName, new EntityCollection($items));
        }
    }
}
