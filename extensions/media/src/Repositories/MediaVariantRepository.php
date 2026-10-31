<?php

declare(strict_types=1);

namespace Extensions\Media\Repositories;

use App\Entities\EntityCollection;
use App\Repositories\BaseRepository;
use Extensions\Media\Entities\MediaVariant;
use Extensions\Media\Enums\MediaColumn;

final class MediaVariantRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return MediaVariant::class;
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

    public function upsertVariant(int $itemId, string $variantKey, string $filename, string $mime, int $width, int $height, int $sizeBytes): MediaVariant
    {
        $existing = $this->query()
            ->where(MediaColumn::MEDIA_ITEM_ID, $itemId)
            ->where(MediaColumn::VARIANT_KEY, $variantKey)
            ->first();

        if ($existing instanceof MediaVariant) {
            $existing->fill([
                MediaColumn::FILENAME->value => $filename,
                MediaColumn::MIME_TYPE->value => $mime,
                MediaColumn::WIDTH->value => $width,
                MediaColumn::HEIGHT->value => $height,
                MediaColumn::SIZE_BYTES->value => $sizeBytes,
            ]);

            return $existing->save();
        }

        return (new MediaVariant([
            MediaColumn::MEDIA_ITEM_ID->value => $itemId,
            MediaColumn::VARIANT_KEY->value => $variantKey,
            MediaColumn::FILENAME->value => $filename,
            MediaColumn::MIME_TYPE->value => $mime,
            MediaColumn::WIDTH->value => $width,
            MediaColumn::HEIGHT->value => $height,
            MediaColumn::SIZE_BYTES->value => $sizeBytes,
        ]))->save();
    }

    public function deleteByItemId(int $itemId): void
    {
        $this->query()->where(MediaColumn::MEDIA_ITEM_ID, $itemId)->delete();
    }
}
