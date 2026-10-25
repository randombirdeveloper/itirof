<?php

declare(strict_types=1);

namespace Extensions\Report\Enums;

enum ReportCaseStatus: string
{
    case OPEN = 'open';
    case RESOLVED = 'resolved';
    case DISMISSED = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => ReportLang::STATUS_OPEN->value,
            self::RESOLVED => ReportLang::STATUS_RESOLVED->value,
            self::DISMISSED => ReportLang::STATUS_DISMISSED->value,
        };
    }
}
