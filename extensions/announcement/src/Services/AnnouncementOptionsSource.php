<?php

declare(strict_types=1);

namespace Extensions\Announcement\Services;

use App\Contracts\PropOptionsSourceInterface;
use Extensions\Announcement\Entities\Announcement;
use Extensions\Announcement\Enums\AnnouncementColumn;
use Extensions\Announcement\Repositories\AnnouncementRepository;

final readonly class AnnouncementOptionsSource implements PropOptionsSourceInterface
{
    public const string SOURCE_KEY = 'announcement.slugs';

    public function __construct(
        private AnnouncementRepository $announcements = new AnnouncementRepository(),
    ) {}

    public function key(): string
    {
        return self::SOURCE_KEY;
    }

    public function options(): array
    {
        $items = $this->announcements->findAllWithTranslations(50);
        $slugs = ['latest'];
        foreach ($items as $item) {
            if (!$item instanceof Announcement) {
                continue;
            }
            $raw = $item->get(AnnouncementColumn::SLUG);
            $slug = is_string($raw) ? $raw : '';
            if ($slug !== '' && !in_array($slug, $slugs, true)) {
                $slugs[] = $slug;
            }
        }

        return $slugs;
    }
}
