<?php

declare(strict_types=1);

namespace Extensions\Ship\Enums;

enum ShipColumn: string
{
    case ID = 'id';
    case GENDER = 'gender';
    case NAME = 'name';
    case NORMALIZED_NAME = 'normalized_name';
    case POPULARITY_RANK = 'popularity_rank';
    case IS_ACTIVE = 'is_active';
    case MALE_NAME_ID = 'male_name_id';
    case FEMALE_NAME_ID = 'female_name_id';
    case MALE_NAME_TEXT = 'male_name_text';
    case FEMALE_NAME_TEXT = 'female_name_text';
    case SHIP_NICKNAME = 'ship_nickname';
    case NOTE = 'note';
    case COMPATIBILITY_SCORE = 'compatibility_score';
    case VOTE_COUNT = 'vote_count';
    case STATUS = 'status';
    case SHIP_ID = 'ship_id';
    case VOTER_HASH = 'voter_hash';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';

    public function label(): string
    {
        return $this->value;
    }
}
