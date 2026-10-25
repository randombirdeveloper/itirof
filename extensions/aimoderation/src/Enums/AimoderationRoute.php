<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Enums;

enum AimoderationRoute: string
{
    case ADMIN_INDEX = 'aimoderation.admin.index';
    case ADMIN_SETTINGS = 'aimoderation.admin.settings';
    case ADMIN_TEST = 'aimoderation.admin.test';

    public function label(): string
    {
        return $this->value;
    }
}
