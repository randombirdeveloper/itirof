<?php

declare(strict_types=1);

namespace Extensions\Report\Enums;

enum ReportPermission: string
{
    case VIEW = 'report.view';
    case MODERATE = 'report.moderate';
    case SETTINGS = 'report.settings';

    public function label(): string
    {
        return $this->value;
    }
}
