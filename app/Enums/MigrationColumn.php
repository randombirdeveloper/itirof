<?php

declare(strict_types=1);

namespace App\Enums;

enum MigrationColumn: string
{
    case ID = 'id';
    case MIGRATION = 'migration';
    case RAN_AT = 'ran_at';
    public function label(): string
    {
        return $this->value;
    }
}
