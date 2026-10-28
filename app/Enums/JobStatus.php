<?php

declare(strict_types=1);

namespace App\Enums;

enum JobStatus: string
{
    case PENDING = 'pending';
    case RESERVED = 'reserved';
    case COMPLETED = 'completed';
    case FAILED = 'failed';

    public function label(): string
    {
        return $this->value;
    }
}
