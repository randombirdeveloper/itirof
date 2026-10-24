<?php

declare(strict_types=1);

namespace Extensions\Menu\Repositories;

use App\Entities\EntityCollection;
use App\Enums\Locale;
use App\Repositories\BaseRepository;
use Extensions\Menu\Entities\MenuItemTranslation;
use Extensions\Menu\Enums\MenuColumn;
use Extensions\Menu\Enums\MenuTable;

final class MenuItemTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return MenuItemTranslation::class;
    }

    public function findByItemId(int $itemId): EntityCollection
    {
        return $this->query()->where(MenuColumn::ITEM_ID, $itemId)->findAll();
    }

    public function findByItemAndLocale(int $itemId, Locale|string $locale): ?MenuItemTranslation
    {
        $code = $locale instanceof Locale ? $locale->value : $locale;
        $entity = $this->query()
            ->where(MenuColumn::ITEM_ID, $itemId)
            ->where(MenuColumn::LOCALE, $code)
            ->first();

        return $entity instanceof MenuItemTranslation ? $entity : null;
    }

    public function upsert(int $itemId, Locale|string $locale, string $label): MenuItemTranslation
    {
        $code = $locale instanceof Locale ? $locale->value : $locale;
        $existing = $this->findByItemAndLocale($itemId, $code);
        if ($existing !== null) {
            return $existing->update([MenuColumn::LABEL->value => $label]);
        }

        $translation = new MenuItemTranslation([
            MenuColumn::ITEM_ID->value => $itemId,
            MenuColumn::LOCALE->value => $code,
            MenuColumn::LABEL->value => $label,
        ]);

        return $translation->save();
    }

    public function deleteByItemId(int $itemId): void
    {
        $this->connection->table(MenuTable::MENU_ITEM_TRANSLATIONS->value)
            ->where(MenuColumn::ITEM_ID, $itemId)
            ->delete();
    }

    public function deleteByItemIds(array $itemIds): void
    {
        if ($itemIds === []) {
            return;
        }
        $this->connection->table(MenuTable::MENU_ITEM_TRANSLATIONS->value)
            ->whereIn(MenuColumn::ITEM_ID, $itemIds)
            ->delete();
    }
}
