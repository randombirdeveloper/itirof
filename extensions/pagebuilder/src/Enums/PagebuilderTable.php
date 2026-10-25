<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Enums;

enum PagebuilderTable: string
{
    case LAYOUTS = 'pb_layouts';
    case LAYOUT_VERSIONS = 'pb_layout_versions';
    public function label(): string
    {
        return $this->value;
    }
}
