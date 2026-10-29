<?php

declare(strict_types=1);

namespace Extensions\Feed\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Feed\Enums\FeedSettingKey;
use Extensions\Feed\Repositories\FeedSettingRepository;

final readonly class FeedDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private FeedSettingRepository $settingRepo = new FeedSettingRepository(),
    ) {}

    public function run(): void
    {
        $defaults = [
            FeedSettingKey::RSS_ENABLED->value => '1',
            FeedSettingKey::JSON_FEED_ENABLED->value => '1',
            FeedSettingKey::OG_IMAGE_ENABLED->value => '1',
            FeedSettingKey::FEED_LIMIT->value => '50',
            FeedSettingKey::FEED_CACHE_TTL->value => '300',
            FeedSettingKey::FEED_TITLE->value => 'Latest Confessions',
            FeedSettingKey::FEED_DESCRIPTION->value => 'Community confessions and stories',
        ];

        $current = $this->settingRepo->getMap();
        foreach ($defaults as $key => $value) {
            if (!isset($current[$key])) {
                $this->settingRepo->upsert($key, $value);
            }
        }
    }
}
