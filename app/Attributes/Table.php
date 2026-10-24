<?php

declare(strict_types=1);

namespace App\Attributes;

use Attribute;
use BackedEnum;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Table
{
    public string $name;

    public function __construct(BackedEnum|string $table)
    {
        $this->name = $table instanceof BackedEnum ? (string) $table->value : $table;
    }
}
