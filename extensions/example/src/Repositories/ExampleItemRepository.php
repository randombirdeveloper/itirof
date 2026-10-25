<?php

declare(strict_types=1);

namespace Extensions\Example\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Example\Entities\ExampleItem;
use Extensions\Example\Enums\ExampleColumn;

final class ExampleItemRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return ExampleItem::class;
    }

    public function findByCode(string $code): ?ExampleItem
    {
        $entity = $this->query()
            ->where(ExampleColumn::CODE, $code)
            ->first();

        return $entity instanceof ExampleItem ? $entity : null;
    }

    public function save(ExampleItem $item): ExampleItem
    {
        return $item->save();
    }
}
