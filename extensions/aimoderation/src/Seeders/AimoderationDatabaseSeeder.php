<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Aimoderation\Repositories\AimoderationSettingRepository;

final readonly class AimoderationDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private AimoderationSettingRepository $settings = new AimoderationSettingRepository(),
    ) {}

    public function run(): void
    {
        $defaults = [
            'enabled' => '1',
            'primary_provider' => 'deepseek',
            'fallback_provider' => 'openai',
            'model' => 'deepseek-chat',
            'reject_threshold' => '70',
            'review_threshold' => '45',
            'daily_cap' => '2000',
            'timeout_seconds' => '4',
            'failure_policy' => 'pending',
        ];
        $existing = $this->settings->getMap();
        foreach ($defaults as $key => $value) {
            if (!isset($existing[$key])) {
                $this->settings->upsert($key, $value);
            }
        }
    }
}
