<?php

declare(strict_types=1);

namespace Extensions\Report\Enums;

enum ReportTable: string
{
    case CATEGORIES = 'rp_categories';
    case CATEGORY_TRANSLATIONS = 'rp_category_translations';
    case CASES = 'rp_cases';
    case REPORTS = 'rp_reports';
    case SETTINGS = 'rp_settings';

    public function label(): string
    {
        return $this->value;
    }
}
