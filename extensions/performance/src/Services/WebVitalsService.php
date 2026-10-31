<?php

declare(strict_types=1);

namespace Extensions\Performance\Services;

use Extensions\Performance\DTO\Request\RecordWebVitalsRequest;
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

    public function getSummary(): array
    {
        return $this->metricRepo->getSummary();
    }

    public function recent(int $limit = 20): array
    {
        return $this->metricRepo->recent($limit);
    }

    public function ingestBeacon(RecordWebVitalsRequest $dto, ?string $userAgent): void
    {
        $path = $dto->path !== '' ? $dto->path : '/';
        if ($dto->metrics !== []) {
            foreach (array_slice($dto->metrics, 0, 10) as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $metric = is_string($item['metric'] ?? null) ? $item['metric'] : '';
                $rawVal = $item['value'] ?? null;
                $value = is_scalar($rawVal) ? (string) $rawVal : '0';
                $rating = is_string($item['rating'] ?? null) ? $item['rating'] : 'good';
                if ($metric !== '') {
                    $this->ingest($metric, $value, $rating, $path, $userAgent);
                }
            }

            return;
        }

        if ($dto->metric !== '') {
            $this->ingest($dto->metric, $dto->value, $dto->rating, $path, $userAgent);
        }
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
