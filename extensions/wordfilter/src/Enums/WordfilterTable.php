<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Enums;

enum WordfilterTable: string
{
    case TERMS = 'wf_terms';
    case SETTINGS = 'wf_settings';
    case HITS = 'wf_hits';

    public function label(): string
    {
        return $this->value;
    }
}
