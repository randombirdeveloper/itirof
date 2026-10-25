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

#[Table(ReportTable::CASES)]
#[Fillable(
    ReportColumn::TARGET_TYPE,
    ReportColumn::TARGET_ID,
    ReportColumn::TOP_CATEGORY_ID,
    ReportColumn::REPORT_COUNT,
    ReportColumn::MAX_SEVERITY,
    ReportColumn::STATUS,
    ReportColumn::TARGET_TITLE,
    ReportColumn::TARGET_EXCERPT,
    ReportColumn::TARGET_URL,
    ReportColumn::RESOLUTION_NOTE,
    ReportColumn::RESOLVED_BY,
    ReportColumn::VERSION,
)]
#[Hidden]
final class ReportCase extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function entries(): Relation
    {
        return $this->hasMany(
            ReportEntry::class,
            ReportColumn::CASE_ID,
            ReportColumn::ID,
        );
    }

    public function targetType(): string
    {
        $val = $this->get(ReportColumn::TARGET_TYPE);

        return is_string($val) ? $val : '';
    }

    public function targetId(): int
    {
        $val = $this->get(ReportColumn::TARGET_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function topCategoryId(): int
    {
        $val = $this->get(ReportColumn::TOP_CATEGORY_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function reportCount(): int
    {
        $val = $this->get(ReportColumn::REPORT_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function maxSeverity(): int
    {
        $val = $this->get(ReportColumn::MAX_SEVERITY);

        return is_numeric($val) ? (int) $val : 1;
    }

    public function status(): string
    {
        $val = $this->get(ReportColumn::STATUS);

        return is_string($val) ? $val : 'open';
    }

    public function targetTitle(): string
    {
        $val = $this->get(ReportColumn::TARGET_TITLE);

        return is_string($val) ? $val : '';
    }

    public function targetExcerpt(): string
    {
        $val = $this->get(ReportColumn::TARGET_EXCERPT);

        return is_string($val) ? $val : '';
    }

    public function targetUrl(): string
    {
        $val = $this->get(ReportColumn::TARGET_URL);

        return is_string($val) ? $val : '';
    }

    public function resolutionNote(): string
    {
        $val = $this->get(ReportColumn::RESOLUTION_NOTE);

        return is_string($val) ? $val : '';
    }
}
