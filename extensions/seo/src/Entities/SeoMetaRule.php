<?php

declare(strict_types=1);

namespace Extensions\Seo\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Seo\Enums\SeoColumn;
use Extensions\Seo\Enums\SeoTable;

#[Table(SeoTable::META_RULES)]
#[Fillable(
    SeoColumn::PATH_PATTERN,
    SeoColumn::TITLE,
    SeoColumn::DESCRIPTION,
    SeoColumn::KEYWORDS,
    SeoColumn::ROBOTS,
    SeoColumn::OG_IMAGE,
    SeoColumn::IS_ACTIVE,
)]
#[Hidden]
final class SeoMetaRule extends BaseEntity
{
    public static function usesTimestamps(): bool
    {
        return true;
    }

    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function pathPattern(): string
    {
        $val = $this->get(SeoColumn::PATH_PATTERN);

        return is_string($val) ? $val : '';
    }

    public function title(): ?string
    {
        $val = $this->get(SeoColumn::TITLE);

        return is_string($val) ? $val : null;
    }

    public function description(): ?string
    {
        $val = $this->get(SeoColumn::DESCRIPTION);

        return is_string($val) ? $val : null;
    }

    public function keywords(): ?string
    {
        $val = $this->get(SeoColumn::KEYWORDS);

        return is_string($val) ? $val : null;
    }

    public function robots(): ?string
    {
        $val = $this->get(SeoColumn::ROBOTS);

        return is_string($val) ? $val : null;
    }

    public function ogImage(): ?string
    {
        $val = $this->get(SeoColumn::OG_IMAGE);

        return is_string($val) ? $val : null;
    }

    public function isActive(): bool
    {
        return (bool) $this->get(SeoColumn::IS_ACTIVE);
    }
}
