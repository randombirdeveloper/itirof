<?php

declare(strict_types=1);

namespace Extensions\Announcement\Repositories;

use App\Enums\Locale;
use App\Repositories\BaseRepository;
use Extensions\Announcement\Entities\AnnouncementTranslation;
use Extensions\Announcement\Enums\AnnouncementColumn;

final class AnnouncementTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return AnnouncementTranslation::class;
    }

    public function saveTranslation(
        int $announcementId,
        Locale $locale,
        string $badgeLabel,
        string $title,
        string $body,
        ?string $ctaLabel = null,
        ?string $ctaUrl = null,
    ): AnnouncementTranslation {
        $existing = $this->query()
            ->where(AnnouncementColumn::ANNOUNCEMENT_ID, $announcementId)
            ->where(AnnouncementColumn::LOCALE, $locale->value)
            ->first();

        if ($existing instanceof AnnouncementTranslation) {
            $existing->fill([
                AnnouncementColumn::BADGE_LABEL->value => $badgeLabel,
                AnnouncementColumn::TITLE->value => $title,
                AnnouncementColumn::BODY->value => $body,
                AnnouncementColumn::CTA_LABEL->value => $ctaLabel,
                AnnouncementColumn::CTA_URL->value => $ctaUrl,
            ]);

            return $existing->save();
        }

        $created = new AnnouncementTranslation([
            AnnouncementColumn::ANNOUNCEMENT_ID->value => $announcementId,
            AnnouncementColumn::LOCALE->value => $locale->value,
            AnnouncementColumn::BADGE_LABEL->value => $badgeLabel,
            AnnouncementColumn::TITLE->value => $title,
            AnnouncementColumn::BODY->value => $body,
            AnnouncementColumn::CTA_LABEL->value => $ctaLabel,
            AnnouncementColumn::CTA_URL->value => $ctaUrl,
        ]);

        return $created->save();
    }

    public function deleteByAnnouncementId(int $announcementId): void
    {
        $this->query()
            ->where(AnnouncementColumn::ANNOUNCEMENT_ID, $announcementId)
            ->delete();
    }
}
