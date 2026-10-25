<?php

declare(strict_types=1);

namespace Extensions\Example\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Example\Enums\ExampleColumn;
use Extensions\Example\Enums\ExampleTable;

#[Table(ExampleTable::ITEMS)]
#[Fillable(ExampleColumn::CODE, ExampleColumn::VERSION)]
#[Hidden(ExampleColumn::DELETED_AT)]
final class ExampleItem extends BaseEntity
{
    public function code(): string
    {
        $raw = $this->get(ExampleColumn::CODE);

        return is_string($raw) ? $raw : '';
    }
}
