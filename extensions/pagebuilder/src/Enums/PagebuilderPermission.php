<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Enums;

enum PagebuilderPermission: string
{
    case VIEW = 'pagebuilder.view';
    case EDIT = 'pagebuilder.edit';
    case PUBLISH = 'pagebuilder.publish';
    public function label(): string
    {
        return $this->value;
    }
}
