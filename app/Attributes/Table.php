<?php

declare(strict_types=1);

namespace App\Attributes;

use App\Enums\TableName;
use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Table
{
    public string $name;

    public function __construct(TableName|string $table)
    {
        $this->name = $table instanceof TableName ? $table->value : $table;
    }
}
