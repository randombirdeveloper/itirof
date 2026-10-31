<?php

declare(strict_types=1);

namespace Extensions\Confession\Scheduling;

use App\Contracts\ScheduledTaskInterface;
use Extensions\Confession\Entities\Confession;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\PopularPeriod;
use Extensions\Confession\Repositories\ConfessionRepository;
use Extensions\Confession\Services\SettingService;

final readonly class RefreshPopularConfessionsTask implements ScheduledTaskInterface
{
    public const string TASK_KEY = 'confession.refresh_popular';

    public function __construct(
        private ConfessionRepository $confessions,
        private ?SettingService $settings = null,
    ) {}

    public function key(): string
    {
        return self::TASK_KEY;
    }

    public function cronExpression(): string
    {
        return '*/30 * * * *';
    }

    public function run(): void
    {
        $items = $this->confessions->findPublishedForFeed(60);
        $now = time();
        $storyRank = 0;

        foreach ($items as $confession) {
            if (!$confession instanceof Confession) {
                continue;
            }
            $publishedAt = $confession->publishedAt();
            $ts = is_string($publishedAt) && $publishedAt !== '' ? (strtotime($publishedAt) ?: $now) : $now;
            $ageSeconds = max(0, $now - $ts);

            $period = match (true) {
                $ageSeconds <= 86400 => PopularPeriod::TODAY,
                $ageSeconds <= 604800 => PopularPeriod::WEEK,
                $ageSeconds <= 2592000 => PopularPeriod::MONTH,
                default => PopularPeriod::ALL,
            };

            $isStory = ($storyRank < 8 && ($confession->upvoteCount() >= 2 || $ageSeconds <= 172800)) ? 1 : 0;
            if ($isStory === 1) {
                $storyRank++;
            }

            if ($confession->popularPeriod() !== $period->value || ($confession->isStory() ? 1 : 0) !== $isStory) {
                $confession->set(ConfessionColumn::POPULAR_PERIOD, $period->value);
                $confession->set(ConfessionColumn::IS_STORY, $isStory);
                $this->confessions->save($confession);
            }
        }

        $this->settings?->flushViewCache();
    }
}
