<?php

declare(strict_types=1);

namespace Extensions\Menu\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use App\Enums\Locale;
use Extensions\Menu\Enums\MenuColumn;
use Extensions\Menu\Enums\MenuTable;

#[Table(MenuTable::MENU_ITEM_TRANSLATIONS)]
#[Fillable(
    MenuColumn::ITEM_ID,
    MenuColumn::LOCALE,
    MenuColumn::LABEL,
)]
#[Hidden]
final class MenuItemTranslation extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesTimestamps(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function itemId(): int
    {
        $raw = $this->get(MenuColumn::ITEM_ID);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function locale(): Locale
    {
        $raw = $this->get(MenuColumn::LOCALE);

        return is_string($raw) ? (Locale::tryFrom($raw) ?? Locale::EN) : Locale::EN;
    }

    public function localeCode(): string
    {
        $raw = $this->get(MenuColumn::LOCALE);

        return is_string($raw) ? $raw : Locale::EN->value;
    }

    public function label(): string
    {
        $raw = $this->get(MenuColumn::LABEL);

        return is_string($raw) ? $raw : '';
    }

    public function item(): Relation
    {
        return $this->belongsTo(MenuItem::class, MenuColumn::ITEM_ID, MenuColumn::ID);
    }
}
