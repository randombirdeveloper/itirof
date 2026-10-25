<?php

declare(strict_types=1);

namespace Extensions\Example\Enums;

enum ExampleTable: string
{
    case ITEMS = 'example_items';
    public function label(): string
    {
        return $this->value;
    }
}
