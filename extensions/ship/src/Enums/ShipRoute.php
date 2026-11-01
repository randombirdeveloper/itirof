<?php

declare(strict_types=1);

namespace Extensions\Ship\Enums;

enum ShipRoute: string
{
    case INDEX = 'ship.index';
    case CREATE = 'ship.create';
    case VOTE = 'ship.vote';
    case ADMIN_INDEX = 'ship.admin.index';
    case ADMIN_STATUS = 'ship.admin.status';
    case ADMIN_PAIR_DELETE = 'ship.admin.pair_delete';
    case ADMIN_NAME_STORE = 'ship.admin.name_store';
    case ADMIN_NAME_UPDATE = 'ship.admin.name_update';
    case ADMIN_NAME_DELETE = 'ship.admin.name_delete';
    case ADMIN_NAME_TOGGLE = 'ship.admin.name_toggle';
    case ADMIN_SETTINGS = 'ship.admin.settings';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-heart-pulse';
    }
}
