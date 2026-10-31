<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Enums;

enum CampusboardTable: string
{
    case LISTINGS = 'cb_listings';
    case RESPONSES = 'cb_responses';

    public function label(): string
    {
        return $this->value;
    }
}
