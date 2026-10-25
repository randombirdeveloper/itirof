<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Contracts\AdminNavigationRegistryInterface;

final class AdminNavigationRegistry implements AdminNavigationRegistryInterface
{
    private array $items = [];

    public function register(AdminNavItem $item): void
    {
        $this->items[$item->key] = $item;
    }

    public function find(string $key): ?AdminNavItem
    {
        $item = $this->items[$key] ?? null;

        return $item instanceof AdminNavItem ? $item : null;
    }

    public function all(): array
    {
        $list = array_values(array_filter(
            $this->items,
            static fn(mixed $item): bool => $item instanceof AdminNavItem,
        ));

        usort(
            $list,
            static function (AdminNavItem $a, AdminNavItem $b): int {
                $groupCmp = $a->group->order() <=> $b->group->order();
                if ($groupCmp !== 0) {
                    return $groupCmp;
                }
                $orderCmp = $a->order <=> $b->order;
                if ($orderCmp !== 0) {
                    return $orderCmp;
                }

                return $a->key <=> $b->key;
            },
        );

        return $list;
    }

    public function removeByExtension(string $extensionNamespace): void
    {
        if ($extensionNamespace === '') {
            return;
        }

        foreach ($this->items as $key => $item) {
            if ($item instanceof AdminNavItem && $item->extensionNamespace === $extensionNamespace) {
                unset($this->items[$key]);
            }
        }
    }
}
