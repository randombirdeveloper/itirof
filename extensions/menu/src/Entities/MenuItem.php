<?php

declare(strict_types=1);

namespace Extensions\Menu\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use Extensions\Menu\Enums\MenuColumn;
use Extensions\Menu\Enums\MenuTable;
use Extensions\Menu\Enums\MenuTargetType;

#[Table(MenuTable::MENU_ITEMS)]
#[Fillable(
    MenuColumn::MENU_ID,
    MenuColumn::PARENT_ID,
    MenuColumn::POSITION,
    MenuColumn::TARGET_TYPE,
    MenuColumn::TARGET_VALUE,
)]
#[Hidden(MenuColumn::DELETED_AT)]
final class MenuItem extends BaseEntity
{
    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function menuId(): int
    {
        $raw = $this->get(MenuColumn::MENU_ID);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function parentId(): ?int
    {
        $raw = $this->get(MenuColumn::PARENT_ID);

        return is_numeric($raw) ? (int) $raw : null;
    }

    public function position(): int
    {
        $raw = $this->get(MenuColumn::POSITION);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function targetType(): MenuTargetType
    {
        $raw = $this->get(MenuColumn::TARGET_TYPE);

        return is_string($raw) ? (MenuTargetType::tryFrom($raw) ?? MenuTargetType::PATH) : MenuTargetType::PATH;
    }

    public function targetValue(): string
    {
        $raw = $this->get(MenuColumn::TARGET_VALUE);

        return is_string($raw) ? $raw : '';
    }

    public function menu(): Relation
    {
        return $this->belongsTo(Menu::class, MenuColumn::MENU_ID, MenuColumn::ID);
    }

    public function translations(): Relation
    {
        return $this->hasMany(MenuItemTranslation::class, MenuColumn::ITEM_ID, MenuColumn::ID);
    }
}
