<?php

declare(strict_types=1);

namespace App\Enums;

enum SqlOperator: string
{
    case EQ = '=';
    case NEQ = '!=';
    case LT = '<';
    case LTE = '<=';
    case GT = '>';
    case GTE = '>=';
    case IN = 'IN';
    case LIKE = 'LIKE';
    case IS_NULL = 'IS NULL';
    case IS_NOT_NULL = 'IS NOT NULL';

    public function label(): string
    {
        return $this->value;
    }
}
