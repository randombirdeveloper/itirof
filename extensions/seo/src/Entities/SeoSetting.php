<?php

declare(strict_types=1);

namespace Extensions\Seo\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Seo\Enums\SeoColumn;
use Extensions\Seo\Enums\SeoTable;

#[Table(SeoTable::SETTINGS)]
#[Fillable(
    SeoColumn::SETTING_KEY,
    SeoColumn::SETTING_VALUE,
)]
#[Hidden]
final class SeoSetting extends BaseEntity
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

    public function key(): string
    {
        $val = $this->get(SeoColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function value(): string
    {
        $val = $this->get(SeoColumn::SETTING_VALUE);

        return is_string($val) ? $val : '';
    }
}
