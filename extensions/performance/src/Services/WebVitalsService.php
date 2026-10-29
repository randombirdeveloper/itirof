<?php

declare(strict_types=1);

namespace Extensions\Performance\Services;

use Extensions\Performance\Entities\WebVitalsMetric;
use Extensions\Performance\Enums\PerformanceSettingKey;
use Extensions\Performance\Repositories\PerformanceSettingRepository;
use Extensions\Performance\Repositories\WebVitalsMetricRepository;

final readonly class WebVitalsService
{
    public function __construct(
        private WebVitalsMetricRepository $metricRepo = new WebVitalsMetricRepository(),
        private PerformanceSettingRepository $settingRepo = new PerformanceSettingRepository(),
    ) {}

    public function isEnabled(): bool
    {
        $settings = $this->settingRepo->getMap();

        return $this->settingRepo->bool($settings, PerformanceSettingKey::WEB_VITALS_ENABLED->value, true);
    }

    public function ingest(string $metric, string $value, string $rating, string $path, ?string $userAgent): ?WebVitalsMetric
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $device = $this->detectDevice($userAgent);

        return $this->metricRepo->record($metric, $value, $rating, $path, $device);
    }

    private function detectDevice(?string $userAgent): string
    {
        if ($userAgent === null || $userAgent === '') {
            return 'desktop';
        }

        $ua = strtolower($userAgent);
        if (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone') || str_contains($ua, 'ipad')) {
            return 'mobile';
        }

        return 'desktop';
    }
}
