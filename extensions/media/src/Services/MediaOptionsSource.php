<?php

declare(strict_types=1);

namespace Extensions\Media\Services;

use App\Contracts\PropOptionsSourceInterface;
use Extensions\Media\Entities\MediaItem;
use Extensions\Media\Repositories\MediaItemRepository;

final readonly class MediaOptionsSource implements PropOptionsSourceInterface
{
    public const string SOURCE_KEY = 'media.items';

    public function __construct(
        private MediaItemRepository $items = new MediaItemRepository(),
    ) {}

    public function key(): string
    {
        return self::SOURCE_KEY;
    }

    public function options(): array
    {
        $options = [];
        foreach ($this->items->findAllOrdered(100) as $item) {
            if ($item instanceof MediaItem && $item->id() !== null) {
                $options[] = [
                    'value' => $item->filename(),
                    'label' => $item->originalName() !== '' ? $item->originalName() : $item->filename(),
                ];
            }
        }

        return $options;
    }
}

