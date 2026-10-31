<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Campusboard\Enums\CampusboardColumn;
use Extensions\Campusboard\Enums\CampusboardTable;

#[Table(CampusboardTable::RESPONSES)]
#[Fillable(
    CampusboardColumn::LISTING_ID,
    CampusboardColumn::AUTHOR_ALIAS,
    CampusboardColumn::MESSAGE_TEXT,
)]
#[Hidden]
final class CampusboardResponse extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function listingId(): int
    {
        $val = $this->get(CampusboardColumn::LISTING_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function authorAlias(): string
    {
        $val = $this->get(CampusboardColumn::AUTHOR_ALIAS);

        return is_string($val) ? $val : '';
    }

    public function messageText(): string
    {
        $val = $this->get(CampusboardColumn::MESSAGE_TEXT);

        return is_string($val) ? $val : '';
    }
}
