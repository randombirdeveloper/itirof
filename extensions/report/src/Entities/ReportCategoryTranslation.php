<?php

declare(strict_types=1);

namespace Extensions\Report\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Report\Enums\ReportColumn;
use Extensions\Report\Enums\ReportTable;

#[Table(ReportTable::CATEGORY_TRANSLATIONS)]
#[Fillable(
    ReportColumn::CATEGORY_ID,
    ReportColumn::LOCALE,
    ReportColumn::NAME,
    ReportColumn::DESCRIPTION,
    ReportColumn::VERSION,
)]
#[Hidden]
final class ReportCategoryTranslation extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function locale(): string
    {
        $val = $this->get(ReportColumn::LOCALE);

        return is_string($val) ? $val : 'tr';
    }

    public function name(): string
    {
        $val = $this->get(ReportColumn::NAME);

        return is_string($val) ? $val : '';
    }

    public function description(): string
    {
        $val = $this->get(ReportColumn::DESCRIPTION);

        return is_string($val) ? $val : '';
    }
}
