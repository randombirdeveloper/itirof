<?php

declare(strict_types=1);

namespace App\Entities;

use App\Contracts\ConnectionInterface;
use App\Database\ConnectionManager;
use App\Enums\EntityMetadataColumn;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\SortDirection;
use App\Enums\SqlOperator;
use App\Exceptions\DatabaseException;
use BackedEnum;
use DateTimeImmutable;
use DateTimeZone;

abstract class BaseEntity
{
    use EntityRelationTrait;

    private static ?ConnectionInterface $connection = null;

    protected array $attributes = [];
    protected array $original = [];
    protected bool $exists = false;

    public function __construct(array $attributes = [])
    {
        if ($attributes !== []) {
            $this->fill($attributes);
        }
    }

    public static function setConnection(ConnectionInterface $connection): void
    {
        self::$connection = $connection;
    }

    public static function connection(): ConnectionInterface
    {
        return self::$connection ??= new ConnectionManager();
    }

    public static function query(): EntityQuery
    {
        return new EntityQuery(static::class, self::connection());
    }

    public static function find(int $id): ?static
    {
        $entity = static::query()->find($id);

        return $entity instanceof static ? $entity : null;
    }

    public static function findAll(): EntityCollection
    {
        return static::query()->findAll();
    }

    public static function findBy(BackedEnum|string $column, mixed $value): EntityCollection
    {
        return static::query()->findBy($column, $value);
    }

    public static function where(BackedEnum|string $column, mixed $value, SqlOperator $operator = SqlOperator::EQ): EntityQuery
    {
        return static::query()->where($column, $value, $operator);
    }

    public static function orderBy(BackedEnum|string $column, SortDirection $direction = SortDirection::ASC): EntityQuery
    {
        return static::query()->orderBy($column, $direction);
    }

    public static function with(array $relations): EntityQuery
    {
        return static::query()->with($relations);
    }

    public static function paginate(int $perPage = 15, int $page = 1): array
    {
        return static::query()->paginate($perPage, $page);
    }

    public static function count(): int
    {
        return static::query()->count();
    }

    public static function usesSoftDeletes(): bool
    {
        return true;
    }

    public static function usesTimestamps(): bool
    {
        return true;
    }

    public static function usesOptimisticLock(): bool
    {
        return true;
    }

    public function fill(array $attributes): static
    {
        $fillable = $this->fillableColumns();
        foreach ($attributes as $key => $value) {
            $column = (string) $key;
            if (!in_array($column, $fillable, true)) {
                throw new DatabaseException(LangKey::ERROR_MASS_ASSIGNMENT, HttpStatus::UNPROCESSABLE_ENTITY, ['field' => $column]);
            }
            $this->attributes[$column] = $value instanceof BackedEnum ? $value->value : $value;
        }

        return $this;
    }

    public function hydrate(array $row): static
    {
        $this->attributes = $row;
        $this->original = $row;
        $this->exists = true;

        return $this;
    }

    public function get(BackedEnum|string $column): mixed
    {
        $name = $column instanceof BackedEnum ? (string) $column->value : $column;

        return $this->attributes[$name] ?? null;
    }

    public function set(BackedEnum|string $column, mixed $value): static
    {
        $name = $column instanceof BackedEnum ? (string) $column->value : $column;
        $this->attributes[$name] = $value instanceof BackedEnum ? $value->value : $value;

        return $this;
    }

    public function id(): ?int
    {
        $val = $this->get(EntityMetadataColumn::ID);

        return is_numeric($val) ? (int) $val : null;
    }

    public function save(): static
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);

        if (!$this->exists) {
            if (static::usesTimestamps()) {
                $this->attributes[EntityMetadataColumn::CREATED_AT->value] ??= $now;
                $this->attributes[EntityMetadataColumn::UPDATED_AT->value] = $now;
            }
            if (static::usesOptimisticLock()) {
                $this->attributes[EntityMetadataColumn::VERSION->value] = is_numeric($this->attributes[EntityMetadataColumn::VERSION->value] ?? null)
                    ? (int) $this->attributes[EntityMetadataColumn::VERSION->value]
                    : 1;
            }
            $this->attributes[EntityMetadataColumn::ID->value] = static::query()->insert($this->attributes);
            $this->original = $this->attributes;
            $this->exists = true;

            return $this;
        }

        $id = $this->id() ?? throw new DatabaseException(LangKey::ERROR_DATABASE_QUERY);
        if (static::usesTimestamps()) {
            $this->attributes[EntityMetadataColumn::UPDATED_AT->value] = $now;
        }

        $query = static::query()->withTrashed()->where(EntityMetadataColumn::ID, $id);
        if (static::usesOptimisticLock()) {
            $currentVersion = is_numeric($this->original[EntityMetadataColumn::VERSION->value] ?? null)
                ? (int) $this->original[EntityMetadataColumn::VERSION->value]
                : 1;
            $this->attributes[EntityMetadataColumn::VERSION->value] = $currentVersion + 1;
            $query->where(EntityMetadataColumn::VERSION, $currentVersion);
        }

        $payload = $this->attributes;
        unset($payload[EntityMetadataColumn::ID->value]);
        $affected = $query->updateValues($payload);

        if (static::usesOptimisticLock() && $affected === 0) {
            throw new DatabaseException(LangKey::ERROR_OPTIMISTIC_LOCK, HttpStatus::CONFLICT);
        }

        $this->original = $this->attributes;

        return $this;
    }

    public function update(array $attributes): static
    {
        return $this->fill($attributes)->save();
    }

    public function delete(): bool
    {
        $id = $this->id();
        if (!$this->exists || $id === null) {
            return false;
        }

        if (static::usesSoftDeletes()) {
            $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);
            $this->attributes[EntityMetadataColumn::DELETED_AT->value] = $now;
            static::query()->withTrashed()->where(EntityMetadataColumn::ID, $id)->updateValues([
                EntityMetadataColumn::DELETED_AT->value => $now,
            ]);

            return true;
        }

        return $this->forceDelete();
    }

    public function forceDelete(): bool
    {
        $id = $this->id();
        if ($id === null) {
            return false;
        }
        static::query()->withTrashed()->where(EntityMetadataColumn::ID, $id)->forceDelete();
        $this->exists = false;

        return true;
    }

    public function toArray(): array
    {
        $hidden = $this->hiddenColumns();
        $visible = [];
        foreach ($this->attributes as $key => $value) {
            if (is_string($key) && !in_array($key, $hidden, true)) {
                $visible[$key] = $value;
            }
        }

        return $visible;
    }
}
