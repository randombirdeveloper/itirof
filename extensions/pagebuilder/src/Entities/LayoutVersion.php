<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use Extensions\Pagebuilder\Enums\PagebuilderColumn;
use Extensions\Pagebuilder\Enums\PagebuilderTable;

#[Table(PagebuilderTable::LAYOUT_VERSIONS)]
#[Fillable(
    PagebuilderColumn::LAYOUT_ID,
    PagebuilderColumn::VERSION_NO,
    PagebuilderColumn::TREE,
    PagebuilderColumn::CREATED_BY,
    PagebuilderColumn::NOTE,
)]
#[Hidden]
final class LayoutVersion extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function layoutId(): int
    {
        $raw = $this->get(PagebuilderColumn::LAYOUT_ID);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function versionNo(): int
    {
        $raw = $this->get(PagebuilderColumn::VERSION_NO);

        return is_numeric($raw) ? (int) $raw : 1;
    }

    public function tree(): string
    {
        $raw = $this->get(PagebuilderColumn::TREE);

        return is_string($raw) ? $raw : '[]';
    }

    public function createdBy(): int
    {
        $raw = $this->get(PagebuilderColumn::CREATED_BY);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function note(): string
    {
        $raw = $this->get(PagebuilderColumn::NOTE);

        return is_string($raw) ? $raw : '';
    }

    public function layout(): Relation
    {
        return $this->belongsTo(Layout::class, PagebuilderColumn::LAYOUT_ID, PagebuilderColumn::ID);
    }
}
