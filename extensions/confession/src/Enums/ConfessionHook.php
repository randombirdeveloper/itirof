<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ConfessionHook: string
{
    case CARD_ACTIONS = 'confession.card.actions';
    case DETAIL_ACTIONS = 'confession.detail.actions';
    case COMMENT_ACTIONS = 'comment.item.actions';
    case REPORT_TARGET_RESOLVE = 'report.target.resolve';
    case REPORT_TARGET_MODERATE = 'report.target.moderate';

    public function label(): string
    {
        return $this->value;
    }
}
