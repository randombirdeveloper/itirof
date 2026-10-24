<?php

declare(strict_types=1);

namespace App\Enums;

enum RelationType: string
{
    case HAS_ONE = 'has_one';
    case HAS_MANY = 'has_many';
    case BELONGS_TO = 'belongs_to';
    case BELONGS_TO_MANY = 'belongs_to_many';

    public function label(): string
    {
        return $this->value;
    }
}
