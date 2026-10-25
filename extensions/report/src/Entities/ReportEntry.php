<?php

declare(strict_types=1);

namespace Extensions\Report\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Report\Enums\ReportColumn;
use Extensions\Report\Enums\ReportTable;

#[Table(ReportTable::REPORTS)]
#[Fillable(
    ReportColumn::CASE_ID,
    ReportColumn::CATEGORY_ID,
    ReportColumn::REPORTER_HASH,
    ReportColumn::DETAILS,
    ReportColumn::VERSION,
)]
#[Hidden]
final class ReportEntry extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function categoryId(): int
    {
        $val = $this->get(ReportColumn::CATEGORY_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function details(): string
    {
        $val = $this->get(ReportColumn::DETAILS);

        return is_string($val) ? $val : '';
    }
}
