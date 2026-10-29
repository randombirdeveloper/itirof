<?php

declare(strict_types=1);

namespace Extensions\Backup\Enums;

enum BackupTable: string
{
    case ARCHIVES = 'bk_archives';
    case SETTINGS = 'bk_settings';

    public function label(): string
    {
        return $this->value;
    }
}
