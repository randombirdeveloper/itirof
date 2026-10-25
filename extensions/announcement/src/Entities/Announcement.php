<?php

declare(strict_types=1);

namespace Extensions\Announcement\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use Extensions\Announcement\Enums\AnnouncementColumn;
use Extensions\Announcement\Enums\AnnouncementTable;

#[Table(AnnouncementTable::ANNOUNCEMENTS)]
#[Fillable(
    AnnouncementColumn::SLUG,
    AnnouncementColumn::VARIANT,
    AnnouncementColumn::PLACEMENT,
    AnnouncementColumn::PAGE_SCOPE,
    AnnouncementColumn::ICON_CLASS,
    AnnouncementColumn::IS_PINNED,
    AnnouncementColumn::IS_DISMISSIBLE,
    AnnouncementColumn::STATUS,
    AnnouncementColumn::SORT_ORDER,
    AnnouncementColumn::VERSION,
)]
#[Hidden]
final class Announcement extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function translations(): Relation
    {
        return $this->hasMany(
            AnnouncementTranslation::class,
            AnnouncementColumn::ANNOUNCEMENT_ID,
            AnnouncementColumn::ID,
        );
    }
}
