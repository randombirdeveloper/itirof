<?php

declare(strict_types=1);

namespace Extensions\Report\Enums;

enum ReportRelation: string
{
    case TRANSLATIONS = 'translations';
    case ENTRIES = 'entries';

    public function label(): string
    {
        return $this->value;
    }
}
