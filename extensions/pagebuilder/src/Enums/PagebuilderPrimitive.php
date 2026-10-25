<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Enums;

enum PagebuilderPrimitive: string
{
    case CONTAINER = 'container';
    case ROW = 'row';
    case COLUMN = 'column';
    case SECTION = 'section';
    public function label(): string
    {
        return $this->value;
    }
}
