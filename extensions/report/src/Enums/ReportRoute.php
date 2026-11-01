<?php

declare(strict_types=1);

namespace Extensions\Report\Enums;

enum ReportRoute: string
{
    case SUBMIT = 'report.submit';
    case ADMIN_INDEX = 'report.admin.index';
    case ADMIN_RESOLVE = 'report.admin.resolve';
    case ADMIN_CASE_DELETE = 'report.admin.case_delete';
    case ADMIN_CATEGORY_STORE = 'report.admin.category_store';
    case ADMIN_CATEGORY_UPDATE = 'report.admin.category_update';
    case ADMIN_CATEGORY_TOGGLE = 'report.admin.category_toggle';
    case ADMIN_CATEGORY_DELETE = 'report.admin.category_delete';
    case ADMIN_SETTINGS = 'report.admin.settings';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-flag';
    }
}
