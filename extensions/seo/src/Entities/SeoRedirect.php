<?php

declare(strict_types=1);

namespace Extensions\Seo\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Seo\Enums\SeoColumn;
use Extensions\Seo\Enums\SeoTable;

#[Table(SeoTable::REDIRECTS)]
#[Fillable(
    SeoColumn::SOURCE_PATH,
    SeoColumn::TARGET_URL,
    SeoColumn::STATUS_CODE,
    SeoColumn::HIT_COUNT,
    SeoColumn::IS_ACTIVE,
)]
#[Hidden]
final class SeoRedirect extends BaseEntity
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

    public function sourcePath(): string
    {
        $val = $this->get(SeoColumn::SOURCE_PATH);

        return is_string($val) ? $val : '';
    }

    public function targetUrl(): string
    {
        $val = $this->get(SeoColumn::TARGET_URL);

        return is_string($val) ? $val : '';
    }

    public function statusCode(): int
    {
        $val = $this->get(SeoColumn::STATUS_CODE);

        return is_numeric($val) ? (int) $val : 301;
    }

    public function hitCount(): int
    {
        $val = $this->get(SeoColumn::HIT_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function isActive(): bool
    {
        return (bool) $this->get(SeoColumn::IS_ACTIVE);
    }
}
