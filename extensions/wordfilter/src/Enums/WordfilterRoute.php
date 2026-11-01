<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Enums;

enum WordfilterRoute: string
{
    case ADMIN_INDEX = 'wordfilter.admin.index';
    case ADMIN_STORE = 'wordfilter.admin.store';
    case ADMIN_UPDATE = 'wordfilter.admin.update';
    case ADMIN_TOGGLE = 'wordfilter.admin.toggle';
    case ADMIN_DELETE = 'wordfilter.admin.delete';
    case ADMIN_SETTINGS = 'wordfilter.admin.settings';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-filter-circle-xmark';
    }
}
