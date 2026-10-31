<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Campusboard\Enums\CampusboardColumn;
use Extensions\Campusboard\Enums\CampusboardTable;

#[Table(CampusboardTable::LISTINGS)]
#[Fillable(
    CampusboardColumn::BOARD_TYPE,
    CampusboardColumn::TITLE,
    CampusboardColumn::DESCRIPTION,
    CampusboardColumn::LOCATION,
    CampusboardColumn::AUTHOR_ALIAS,
    CampusboardColumn::IS_RESOLVED,
)]
#[Hidden]
final class CampusboardListing extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function boardType(): string
    {
        $val = $this->get(CampusboardColumn::BOARD_TYPE);

        return is_string($val) ? $val : 'lost_found';
    }

    public function title(): string
    {
        $val = $this->get(CampusboardColumn::TITLE);

        return is_string($val) ? $val : '';
    }

    public function description(): string
    {
        $val = $this->get(CampusboardColumn::DESCRIPTION);

        return is_string($val) ? $val : '';
    }

    public function location(): string
    {
        $val = $this->get(CampusboardColumn::LOCATION);

        return is_string($val) ? $val : '';
    }

    public function authorAlias(): string
    {
        $val = $this->get(CampusboardColumn::AUTHOR_ALIAS);

        return is_string($val) ? $val : '';
    }

    public function isResolved(): bool
    {
        $val = $this->get(CampusboardColumn::IS_RESOLVED);

        return (is_numeric($val) ? (int) $val : 0) === 1;
    }
}
