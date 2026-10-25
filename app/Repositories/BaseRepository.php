<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ConnectionInterface;
use App\Entities\BaseEntity;
use App\Entities\EntityCollection;
use App\Entities\EntityQuery;
use BackedEnum;

abstract class BaseRepository
{
    private readonly ConnectionInterface $connection;

    public function __construct(?ConnectionInterface $connection = null)
    {
        $this->connection = $connection ?? BaseEntity::connection();
        BaseEntity::setConnection($this->connection);
    }

    abstract protected function entityClass(): string;

    protected function query(): EntityQuery
    {
        return new EntityQuery($this->entityClass(), $this->connection);
    }

    public function find(int $id): ?BaseEntity
    {
        return $this->query()->find($id);
    }

    public function findAll(): EntityCollection
    {
        return $this->query()->findAll();
    }

    public function findBy(BackedEnum|string $column, mixed $value): EntityCollection
    {
        return $this->query()->findBy($column, $value);
    }

    public function paginate(int $perPage = 15, int $page = 1): array
    {
        return $this->query()->paginate($perPage, $page);
    }

    public function count(): int
    {
        return $this->query()->count();
    }

    public function transaction(callable $callback): mixed
    {
        return $this->connection->transaction($callback);
    }
}
