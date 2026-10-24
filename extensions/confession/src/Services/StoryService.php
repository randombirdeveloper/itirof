<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Contracts\TranslatorInterface;
use App\Enums\Locale;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Repositories\ConfessionRepository;

final readonly class StoryService
{
    public function __construct(
        private ConfessionRepository $confessions,
        private ConfessionService $confessionService,
        private TranslatorInterface $translator,
    ) {}

    public function getActiveStories(int $limit = 8, ?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $stories = [];
        foreach ($this->confessions->findActiveStories($limit) as $confession) {
            if ($confession instanceof Confession) {
                $stories[] = $this->confessionService->formatConfession($confession, $activeLocale);
            }
        }

        return $stories;
    }
}
