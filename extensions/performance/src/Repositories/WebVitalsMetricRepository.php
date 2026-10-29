<?php

declare(strict_types=1);

namespace Extensions\Performance\Repositories;

use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Performance\Entities\WebVitalsMetric;
use Extensions\Performance\Enums\PerformanceColumn;

final class WebVitalsMetricRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return WebVitalsMetric::class;
    }

    public function record(string $metric, string $value, string $rating, string $path, string $device): WebVitalsMetric
    {
        $entity = new WebVitalsMetric([
            PerformanceColumn::METRIC_NAME->value => substr($metric, 0, 32),
            PerformanceColumn::METRIC_VALUE->value => substr($value, 0, 32),
            PerformanceColumn::RATING->value => substr($rating, 0, 32),
            PerformanceColumn::PATH->value => substr($path, 0, 255),
            PerformanceColumn::DEVICE->value => substr($device, 0, 32),
        ]);

        return $entity->save();
    }

    public function recent(int $limit = 50): array
    {
        $rows = $this->query()->orderBy(PerformanceColumn::ID, SortDirection::DESC)->limit($limit)->findAll();
        $items = [];
        foreach ($rows->all() as $row) {
            if ($row instanceof WebVitalsMetric) {
                $items[] = $row;
            }
        }

        return $items;
    }

    public function getSummary(): array
    {
        $rows = $this->query()->orderBy(PerformanceColumn::ID, SortDirection::DESC)->limit(500)->findAll();
        $metrics = [
            'LCP' => ['values' => [], 'good' => 0, 'needs_improvement' => 0, 'poor' => 0],
            'INP' => ['values' => [], 'good' => 0, 'needs_improvement' => 0, 'poor' => 0],
            'CLS' => ['values' => [], 'good' => 0, 'needs_improvement' => 0, 'poor' => 0],
            'FCP' => ['values' => [], 'good' => 0, 'needs_improvement' => 0, 'poor' => 0],
            'TTFB' => ['values' => [], 'good' => 0, 'needs_improvement' => 0, 'poor' => 0],
        ];

        foreach ($rows->all() as $row) {
            if (!$row instanceof WebVitalsMetric) {
                continue;
            }
            $name = strtoupper($row->metricName());
            if (!isset($metrics[$name])) {
                continue;
            }
            $val = is_numeric($row->metricValue()) ? (float) $row->metricValue() : null;
            if ($val !== null) {
                $metrics[$name]['values'][] = $val;
            }
            $rating = strtolower($row->rating());
            if ($rating === 'good') {
                $metrics[$name]['good']++;
            } elseif ($rating === 'needs-improvement' || $rating === 'needs_improvement') {
                $metrics[$name]['needs_improvement']++;
            } elseif ($rating === 'poor') {
                $metrics[$name]['poor']++;
            }
        }

        $summary = [];
        foreach ($metrics as $name => $data) {
            $vals = $data['values'];
            sort($vals);
            $count = count($vals);
            $p75 = 0.0;
            if ($count > 0) {
                $idx = (int) floor($count * 0.75);
                $p75 = $vals[min($idx, $count - 1)];
            }
            $summary[$name] = [
                'count' => $count,
                'p75' => $p75,
                'good' => $data['good'],
                'needs_improvement' => $data['needs_improvement'],
                'poor' => $data['poor'],
            ];
        }

        return $summary;
    }
}
