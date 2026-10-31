<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Enums;

enum AimoderationRoute: string
{
    case ADMIN_INDEX = 'aimoderation.admin.index';
    case ADMIN_SETTINGS = 'aimoderation.admin.settings';
    case ADMIN_TEST = 'aimoderation.admin.test';
    case ADMIN_OVERRIDE = 'aimoderation.admin.override';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-robot';
    }
}
