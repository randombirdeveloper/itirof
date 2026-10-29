<?php

declare(strict_types=1);

namespace Extensions\Performance\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Performance\Enums\PerformanceSettingKey;
use Extensions\Performance\Repositories\PerformanceSettingRepository;

final readonly class PerformanceDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private PerformanceSettingRepository $settingRepo = new PerformanceSettingRepository(),
    ) {}

    public function run(): void
    {
        $defaults = [
            PerformanceSettingKey::PAGE_CACHE_ENABLED->value => '1',
            PerformanceSettingKey::PAGE_CACHE_TTL->value => '3600',
            PerformanceSettingKey::SPECULATION_RULES_ENABLED->value => '1',
            PerformanceSettingKey::SPECULATION_MODE->value => 'moderate',
            PerformanceSettingKey::WEB_VITALS_ENABLED->value => '1',
            PerformanceSettingKey::CACHE_VERSION->value => '1',
            PerformanceSettingKey::CACHE_HITS->value => '0',
            PerformanceSettingKey::CACHE_MISSES->value => '0',
        ];

        $current = $this->settingRepo->getMap();
        foreach ($defaults as $key => $value) {
            if (!isset($current[$key])) {
                $this->settingRepo->upsert($key, $value);
            }
        }
    }
}
