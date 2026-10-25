<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Enums;

enum WordfilterMatchMode: string
{
    case WORD = 'word';
    case CONTAINS = 'contains';

    public function label(): string
    {
        return match ($this) {
            self::WORD => WordfilterLang::MODE_WORD->value,
            self::CONTAINS => WordfilterLang::MODE_CONTAINS->value,
        };
    }
}
