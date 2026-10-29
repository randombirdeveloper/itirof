<?php

declare(strict_types=1);

namespace Extensions\Notification\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Notification\Repositories\NotificationSettingRepository;

final readonly class NotificationDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private NotificationSettingRepository $settings = new NotificationSettingRepository(),
    ) {}

    public function run(): void
    {
        $defaults = [
            'enabled' => '1',
            'poll_interval_seconds' => '30',
        ];

        $map = $this->settings->getMap();
        foreach ($defaults as $key => $val) {
            if (!isset($map[$key])) {
                $this->settings->upsert($key, $val);
            }
        }
    }
}

