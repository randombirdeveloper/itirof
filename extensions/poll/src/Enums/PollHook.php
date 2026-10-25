<?php

declare(strict_types=1);

namespace Extensions\Poll\Enums;

enum PollHook: string
{
    case CONFESSION_COMPOSER_FIELDS = 'confession.composer.fields';
    case CONFESSION_CARD_POLL = 'confession.card.poll';
    case CONFESSION_DETAIL_POLL = 'confession.detail.poll';
    case CONFESSION_CREATED = 'confession.created';

    public function label(): string
    {
        return 'ext.poll.hooks.' . $this->value;
    }
}
