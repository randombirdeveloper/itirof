<?php

declare(strict_types=1);

namespace Extensions\Seo\Enums;

enum SeoChangeFreq: string
{
    case ALWAYS = 'always';
    case HOURLY = 'hourly';
    case DAILY = 'daily';
    case WEEKLY = 'weekly';
    case MONTHLY = 'monthly';
    case YEARLY = 'yearly';
    case NEVER = 'never';

    public function label(): string
    {
        return $this->value;
    }
}
