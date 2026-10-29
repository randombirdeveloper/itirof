<?php

declare(strict_types=1);

namespace Extensions\Backup\Enums;

enum BackupPermission: string
{
    case VIEW = 'backup.view';
    case CREATE = 'backup.create';
    case DELETE = 'backup.delete';
    case SETTINGS = 'backup.settings';

    public function label(): string
    {
        return $this->value;
    }
}
