<?php

declare(strict_types=1);

namespace Extensions\Media\Repositories;

use App\Entities\EntityCollection;
use App\Repositories\BaseRepository;
use Extensions\Media\Entities\MediaItemTranslation;
use Extensions\Media\Enums\MediaColumn;

final class MediaItemTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return MediaItemTranslation::class;
    }

    public function findByItemAndLocale(int $itemId, string $locale): ?MediaItemTranslation
    {
        $entity = $this->query()
            ->where(MediaColumn::MEDIA_ITEM_ID, $itemId)
            ->where(MediaColumn::LOCALE, $locale)
            ->first();

        return $entity instanceof MediaItemTranslation ? $entity : null;
    }

    public function findByItem(int $itemId): EntityCollection
    {
        return $this->query()
            ->where(MediaColumn::MEDIA_ITEM_ID, $itemId)
            ->findAll();
    }

    public function findByItemIds(array $itemIds): EntityCollection
    {
        if ($itemIds === []) {
            return new EntityCollection();
        }

        return $this->query()
            ->whereIn(MediaColumn::MEDIA_ITEM_ID, $itemIds)
            ->findAll();
    }

    public function upsert(int $itemId, string $locale, string $altText, string $caption): MediaItemTranslation
    {
        $existing = $this->findByItemAndLocale($itemId, $locale);
        if ($existing instanceof MediaItemTranslation) {
            $existing->fill([
                MediaColumn::ALT_TEXT->value => $altText,
                MediaColumn::CAPTION->value => $caption,
            ]);

            return $existing->save();
        }

        return (new MediaItemTranslation([
            MediaColumn::MEDIA_ITEM_ID->value => $itemId,
            MediaColumn::LOCALE->value => $locale,
            MediaColumn::ALT_TEXT->value => $altText,
            MediaColumn::CAPTION->value => $caption,
        ]))->save();
    }

    public function deleteByItemId(int $itemId): void
    {
        $this->query()->where(MediaColumn::MEDIA_ITEM_ID, $itemId)->delete();
    }
}
