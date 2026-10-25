<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Enums;

enum PagebuilderRelation: string
{
    case VERSIONS = 'versions';
    case LAYOUT = 'layout';
    public function label(): string
    {
        return $this->value;
    }
}
