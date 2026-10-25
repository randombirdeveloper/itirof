<?php

declare(strict_types=1);

namespace Extensions\Announcement\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Announcement\Enums\AnnouncementColumn;
use Extensions\Announcement\Enums\AnnouncementTable;

#[Table(AnnouncementTable::ANNOUNCEMENT_TRANSLATIONS)]
#[Fillable(
    AnnouncementColumn::ANNOUNCEMENT_ID,
    AnnouncementColumn::LOCALE,
    AnnouncementColumn::BADGE_LABEL,
    AnnouncementColumn::TITLE,
    AnnouncementColumn::BODY,
    AnnouncementColumn::CTA_LABEL,
    AnnouncementColumn::CTA_URL,
)]
#[Hidden]
final class AnnouncementTranslation extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }
}
