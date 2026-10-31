<?php

declare(strict_types=1);

namespace Extensions\Versus\Enums;

enum VersusColumn: string
{
    case ID = 'id';
    case DUEL_ID = 'duel_id';
    case TITLE = 'title';
    case OPTION_A = 'option_a';
    case OPTION_B = 'option_b';
    case VOTES_A = 'votes_a';
    case VOTES_B = 'votes_b';
    case VOTER_KEY = 'voter_key';
    case SIDE = 'side';
    case IS_ACTIVE = 'is_active';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
