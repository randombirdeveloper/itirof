<?php

declare(strict_types=1);

namespace App\Enums;

enum SortDirection: string
{
    case ASC = 'ASC';
    case DESC = 'DESC';

    public function label(): string
    {
        return $this->value;
    }
}
