<?php

declare(strict_types=1);

namespace Extensions\Versus\Enums;

enum VersusTable: string
{
    case DUELS = 'vs_duels';
    case VOTES = 'vs_votes';

    public function label(): string
    {
        return $this->value;
    }
}
