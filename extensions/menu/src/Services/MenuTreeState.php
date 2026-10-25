<?php

declare(strict_types=1);

namespace Extensions\Menu\Services;

use App\Entities\EntityCollection;
use App\Enums\LangKey;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use Extensions\Menu\Entities\MenuItem;
use Extensions\Menu\Enums\MenuLang;

final class MenuTreeState
{
    private array $items = [];

    public function __construct(EntityCollection $collection)
    {
        foreach ($collection as $item) {
            if ($item instanceof MenuItem && $item->id() !== null) {
                $this->items[$item->id()] = $item;
            }
        }
    }

    public function find(int $id): ?MenuItem
    {
        $item = $this->items[$id] ?? null;

        return $item instanceof MenuItem ? $item : null;
    }

    public function require(int $id, string $field = 'item_id'): MenuItem
    {
        return $this->find($id)
            ?? throw new NotFoundException(LangKey::ERROR_NOT_FOUND, [$field => MenuLang::ERROR_NOT_FOUND->value]);
    }

    public function all(): array
    {
        return $this->items;
    }

    public function ids(): array
    {
        return array_keys($this->items);
    }

    public function remove(int $id): void
    {
        unset($this->items[$id]);
    }

    public function siblingsOf(?int $parentId, ?int $excludeItemId = null): array
    {
        $siblings = [];
        foreach ($this->items as $item) {
            if (!$item instanceof MenuItem) {
                continue;
            }
            if ($item->parentId() === $parentId && ($excludeItemId === null || $item->id() !== $excludeItemId)) {
                $siblings[] = $item;
            }
        }

        usort(
            $siblings,
            static fn(MenuItem $a, MenuItem $b): int => $a->position() <=> $b->position() ?: (($a->id() ?? 0) <=> ($b->id() ?? 0)),
        );

        return $siblings;
    }

    public function siblingAt(?int $parentId, int $index): ?MenuItem
    {
        $siblings = $this->siblingsOf($parentId);
        $item = $siblings[$index] ?? null;

        return $item instanceof MenuItem ? $item : null;
    }

    public function siblingCount(?int $parentId): int
    {
        return count($this->siblingsOf($parentId));
    }

    public function indexOf(?int $parentId, int $itemId): int
    {
        foreach ($this->siblingsOf($parentId) as $idx => $sibling) {
            if ($sibling instanceof MenuItem && $sibling->id() === $itemId) {
                return (int) $idx;
            }
        }

        return -1;
    }

    public function depthOf(int $itemId): int
    {
        $depth = 0;
        $cursor = $itemId;
        $visited = [];
        while (!isset($visited[$cursor])) {
            $item = $this->find($cursor);
            if ($item === null) {
                break;
            }
            $visited[$cursor] = true;
            $depth++;
            $parentId = $item->parentId();
            if ($parentId === null) {
                break;
            }
            $cursor = $parentId;
        }

        return $depth;
    }

    public function descendantIdsOf(int $itemId, array $visited = []): array
    {
        if (isset($visited[$itemId])) {
            return [];
        }
        $visited[$itemId] = true;
        $descendants = [];
        foreach ($this->siblingsOf($itemId) as $child) {
            if ($child instanceof MenuItem && $child->id() !== null) {
                $childId = $child->id();
                if (!isset($visited[$childId])) {
                    array_push($descendants, $childId, ...$this->descendantIdsOf($childId, $visited));
                }
            }
        }

        return $descendants;
    }

    public function subtreeHeightOf(int $itemId, array $visited = []): int
    {
        if (isset($visited[$itemId])) {
            return 0;
        }
        $visited[$itemId] = true;
        $maxChildHeight = 0;
        foreach ($this->siblingsOf($itemId) as $child) {
            if ($child instanceof MenuItem && $child->id() !== null) {
                $maxChildHeight = max($maxChildHeight, $this->subtreeHeightOf($child->id(), $visited));
            }
        }

        return 1 + $maxChildHeight;
    }

    public function assertValidMoveTarget(int $itemId, ?int $newParentId, int $maxDepth): void
    {
        if ($newParentId !== null) {
            $this->require($newParentId, 'parent_id');
            if ($newParentId === $itemId || in_array($newParentId, $this->descendantIdsOf($itemId), true)) {
                throw new ValidationException(['parent_id' => MenuLang::ERROR_CYCLE_DETECTED->value]);
            }
        }

        $parentDepth = $newParentId === null ? 0 : $this->depthOf($newParentId);
        if ($parentDepth + $this->subtreeHeightOf($itemId) > $maxDepth) {
            throw new ValidationException(['parent_id' => MenuLang::ERROR_MAX_DEPTH->value]);
        }
    }
}
