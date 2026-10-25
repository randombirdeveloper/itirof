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

#[Table(PagebuilderTable::LAYOUTS)]
#[Fillable(
    PagebuilderColumn::SLOT,
    PagebuilderColumn::DRAFT_TREE,
    PagebuilderColumn::PUBLISHED_VERSION_ID,
    PagebuilderColumn::VERSION,
)]
#[Hidden(PagebuilderColumn::DELETED_AT)]
final class Layout extends BaseEntity
{
    public function slot(): string
    {
        $raw = $this->get(PagebuilderColumn::SLOT);

        return is_string($raw) ? $raw : '';
    }

    public function draftTree(): string
    {
        $raw = $this->get(PagebuilderColumn::DRAFT_TREE);

        return is_string($raw) ? $raw : '[]';
    }

    public function publishedVersionId(): ?int
    {
        $raw = $this->get(PagebuilderColumn::PUBLISHED_VERSION_ID);

        return is_numeric($raw) ? (int) $raw : null;
    }

    public function version(): int
    {
        $raw = $this->get(PagebuilderColumn::VERSION);

        return is_numeric($raw) ? (int) $raw : 1;
    }

    public function versions(): Relation
    {
        return $this->hasMany(LayoutVersion::class, PagebuilderColumn::LAYOUT_ID, PagebuilderColumn::ID);
    }
}
