<?php

declare(strict_types=1);

namespace App\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Enums\EntityMetadataColumn;
use App\Enums\LangKey;
use App\Enums\PivotColumn;
use App\Enums\RelationType;
use App\Exceptions\DatabaseException;
use BackedEnum;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

trait EntityRelationTrait
{
    protected array $loadedRelations = [];

    public static function tableName(): string
    {
        $attrs = (new ReflectionClass(static::class))->getAttributes(Table::class, ReflectionAttribute::IS_INSTANCEOF);
        if ($attrs !== []) {
            return $attrs[0]->newInstance()->name;
        }

        throw new DatabaseException(LangKey::ERROR_DATABASE_QUERY);
    }

    public function setLoadedRelation(string $name, mixed $value): void
    {
        $this->loadedRelations[$name] = $value;
    }

    public function relation(BackedEnum|string $name): mixed
    {
        $key = $name instanceof BackedEnum ? (string) $name->value : $name;
        if (array_key_exists($key, $this->loadedRelations)) {
            return $this->loadedRelations[$key];
        }
        if (!$this->isSafeRelationMethod($key)) {
            return null;
        }
        $rel = $this->{$key}();

        return $rel instanceof Relation
            ? ($this->loadedRelations[$key] = $rel->getResults(self::connection()))
            : null;
    }

    public function isSafeRelationMethod(string $method): bool
    {
        if ($method === '' || !method_exists($this, $method) || method_exists(BaseEntity::class, $method)) {
            return false;
        }
        $ref = new ReflectionMethod($this, $method);
        $returnType = $ref->getReturnType();

        return $ref->isPublic()
            && !$ref->isStatic()
            && $ref->getNumberOfRequiredParameters() === 0
            && $returnType instanceof ReflectionNamedType
            && $returnType->getName() === Relation::class;
    }

    protected function hasOne(string $related, BackedEnum|string $foreignKey, BackedEnum|string $localKey = EntityMetadataColumn::ID): Relation
    {
        return new Relation(RelationType::HAS_ONE, $this, $related, $foreignKey, $localKey);
    }

    protected function hasMany(string $related, BackedEnum|string $foreignKey, BackedEnum|string $localKey = EntityMetadataColumn::ID): Relation
    {
        return new Relation(RelationType::HAS_MANY, $this, $related, $foreignKey, $localKey);
    }

    protected function belongsTo(string $related, BackedEnum|string $foreignKey, BackedEnum|string $ownerKey = EntityMetadataColumn::ID): Relation
    {
        return new Relation(RelationType::BELONGS_TO, $this, $related, $foreignKey, $ownerKey);
    }

    protected function belongsToMany(
        string $related,
        string $pivotEntityClass,
        BackedEnum|string $foreignPivotKey = PivotColumn::USER_ID,
        BackedEnum|string $relatedPivotKey = PivotColumn::ROLE_ID,
    ): Relation {
        return new Relation(
            RelationType::BELONGS_TO_MANY,
            $this,
            $related,
            $foreignPivotKey,
            EntityMetadataColumn::ID,
            $pivotEntityClass,
            $relatedPivotKey,
        );
    }

    private function fillableColumns(): array
    {
        $attrs = (new ReflectionClass(static::class))->getAttributes(Fillable::class, ReflectionAttribute::IS_INSTANCEOF);

        return $attrs !== [] ? $attrs[0]->newInstance()->columns : [];
    }

    private function hiddenColumns(): array
    {
        $attrs = (new ReflectionClass(static::class))->getAttributes(Hidden::class, ReflectionAttribute::IS_INSTANCEOF);

        return $attrs !== [] ? $attrs[0]->newInstance()->columns : [];
    }
}
