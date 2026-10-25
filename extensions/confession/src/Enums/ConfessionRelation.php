<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ConfessionRelation: string
{
    case CATEGORY = 'category';
    case AUTHOR_ROLE = 'authorRole';
    case TAGS = 'tags';
    case COMMENTS = 'comments';
    case TRANSLATIONS = 'translations';
    case CONFESSION = 'confession';
    public function label(): string
    {
        return $this->value;
    }
}
