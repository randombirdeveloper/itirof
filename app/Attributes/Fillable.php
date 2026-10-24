<?php

declare(strict_types=1);

namespace App\Attributes;

use Attribute;
use BackedEnum;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Fillable
{
    public array $columns;

    public function __construct(BackedEnum|string ...$columns)
    {
        $names = [];
        foreach ($columns as $column) {
            $names[] = $column instanceof BackedEnum ? (string) $column->value : $column;
        }
        $this->columns = $names;
    }
}
