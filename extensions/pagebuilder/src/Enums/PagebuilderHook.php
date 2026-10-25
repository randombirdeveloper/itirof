<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Enums;

enum PagebuilderHook: string
{
    case COMPONENT_DATA = 'component.data';

    public function label(): string
    {
        return $this->value;
    }
}
