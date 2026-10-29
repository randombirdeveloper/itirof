<?php

declare(strict_types=1);

namespace Extensions\Backup\Enums;

enum BackupRoute: string
{
    case ADMIN_INDEX = 'backup.admin.index';
    case ADMIN_CREATE = 'backup.admin.create';
    case ADMIN_DELETE = 'backup.admin.delete';
    case ADMIN_SETTINGS = 'backup.admin.settings';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-box-archive';
    }
}
