<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::SETTINGS)]
#[Fillable(
    ConfessionColumn::GROUP_KEY,
    ConfessionColumn::KEY_NAME,
    ConfessionColumn::VALUE_TYPE,
    ConfessionColumn::IS_TRANSLATABLE,
)]
#[Hidden]
final class Setting extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function groupKey(): string
    {
        $raw = $this->get(ConfessionColumn::GROUP_KEY);

        return is_string($raw) ? $raw : '';
    }

    public function keyName(): string
    {
        $raw = $this->get(ConfessionColumn::KEY_NAME);

        return is_string($raw) ? $raw : '';
    }

    public function valueType(): string
    {
        $raw = $this->get(ConfessionColumn::VALUE_TYPE);

        return is_string($raw) ? $raw : 'string';
    }

    public function isTranslatable(): bool
    {
        return (bool) $this->get(ConfessionColumn::IS_TRANSLATABLE);
    }

    public function translations(): Relation
    {
        return $this->hasMany(SettingTranslation::class, ConfessionColumn::SETTING_ID, ConfessionColumn::ID);
    }
}
