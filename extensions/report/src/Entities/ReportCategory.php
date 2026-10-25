<?php

declare(strict_types=1);

namespace Extensions\Report\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use Extensions\Report\Enums\ReportColumn;
use Extensions\Report\Enums\ReportTable;

#[Table(ReportTable::CATEGORIES)]
#[Fillable(
    ReportColumn::SLUG,
    ReportColumn::SEVERITY,
    ReportColumn::IS_ACTIVE,
    ReportColumn::SORT_ORDER,
    ReportColumn::VERSION,
)]
#[Hidden]
final class ReportCategory extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function translations(): Relation
    {
        return $this->hasMany(
            ReportCategoryTranslation::class,
            ReportColumn::CATEGORY_ID,
            ReportColumn::ID,
        );
    }

    public function slug(): string
    {
        $val = $this->get(ReportColumn::SLUG);

        return is_string($val) ? $val : '';
    }

    public function severity(): int
    {
        $val = $this->get(ReportColumn::SEVERITY);

        return is_numeric($val) ? (int) $val : 2;
    }

    public function isActive(): bool
    {
        $val = $this->get(ReportColumn::IS_ACTIVE);

        return (is_numeric($val) ? (int) $val : 0) === 1;
    }

    public function sortOrder(): int
    {
        $val = $this->get(ReportColumn::SORT_ORDER);

        return is_numeric($val) ? (int) $val : 0;
    }
}
