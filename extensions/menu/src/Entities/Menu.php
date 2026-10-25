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

#[Table(MenuTable::MENUS)]
#[Fillable(MenuColumn::SLUG)]
#[Hidden(MenuColumn::DELETED_AT)]
final class Menu extends BaseEntity
{
    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function slug(): string
    {
        $raw = $this->get(MenuColumn::SLUG);

        return is_string($raw) ? $raw : '';
    }

    public function items(): Relation
    {
        return $this->hasMany(MenuItem::class, MenuColumn::MENU_ID, MenuColumn::ID);
    }
}
