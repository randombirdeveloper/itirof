<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ConnectionInterface;
use App\Entities\BaseEntity;
use App\Entities\EntityCollection;
use App\Entities\EntityQuery;

abstract class BaseRepository
{
    protected readonly ConnectionInterface $connection;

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

    public function findAll(): EntityCollection
    {
        return $this->query()->findAll();
    }

    public function count(): int
    {
        return $this->query()->count();
    }
}
