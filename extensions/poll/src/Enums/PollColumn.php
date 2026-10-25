<?php

declare(strict_types=1);

namespace Extensions\Poll\Enums;

enum PollColumn: string
{
    case ID = 'id';
    case SLUG = 'slug';
    case CONFESSION_ID = 'confession_id';
    case PLACEMENT = 'placement';
    case PAGE_SCOPE = 'page_scope';
    case STATUS = 'status';
    case ALLOW_MULTIPLE = 'allow_multiple';
    case IS_PINNED = 'is_pinned';
    case TOTAL_VOTES = 'total_votes';
    case SORT_ORDER = 'sort_order';
    case POLL_ID = 'poll_id';
    case LOCALE = 'locale';
    case QUESTION = 'question';
    case DESCRIPTION = 'description';
    case BADGE_LABEL = 'badge_label';
    case OPTION_ID = 'option_id';
    case LABEL = 'label';
    case VOTE_COUNT = 'vote_count';
    case VOTER_FINGERPRINT = 'voter_fingerprint';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return 'ext.poll.columns.' . $this->value;
    }
}
