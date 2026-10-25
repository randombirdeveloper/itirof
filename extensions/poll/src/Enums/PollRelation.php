<?php

declare(strict_types=1);

namespace Extensions\Poll\Enums;

enum PollRelation: string
{
    case TRANSLATIONS = 'translations';
    case OPTIONS = 'options';

    public function label(): string
    {
        return 'ext.poll.relations.' . $this->value;
    }
}
