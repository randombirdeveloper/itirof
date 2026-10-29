<?php

declare(strict_types=1);

namespace Extensions\Performance\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Performance\Entities\PerformanceSetting;
use Extensions\Performance\Enums\PerformanceColumn;

final class PerformanceSettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return PerformanceSetting::class;
    }

    public function getMap(): array
    {
        $all = $this->query()->findAll();
        $map = [];
        foreach ($all->all() as $row) {
            if ($row instanceof PerformanceSetting) {
                $map[$row->key()] = $row->value() ?? '';
            }
        }

        return $map;
    }

    public function upsert(string $key, ?string $value): PerformanceSetting
    {
        $existing = $this->query()->where(PerformanceColumn::SETTING_KEY, $key)->first();
        if ($existing instanceof PerformanceSetting) {
            $existing->set(PerformanceColumn::SETTING_VALUE, $value);

            return $existing->save();
        }

        $setting = new PerformanceSetting([
            PerformanceColumn::SETTING_KEY->value => $key,
            PerformanceColumn::SETTING_VALUE->value => $value,
        ]);

        return $setting->save();
    }

    public function increment(string $key): void
    {
        $existing = $this->query()->where(PerformanceColumn::SETTING_KEY, $key)->first();
        if ($existing instanceof PerformanceSetting) {
            $current = is_numeric($existing->value()) ? (int) $existing->value() : 0;
            $existing->set(PerformanceColumn::SETTING_VALUE, (string) ($current + 1));
            $existing->save();

            return;
        }

        $setting = new PerformanceSetting([
            PerformanceColumn::SETTING_KEY->value => $key,
            PerformanceColumn::SETTING_VALUE->value => '1',
        ]);
        $setting->save();
    }

    public function bool(array $map, string $key, bool $default = false): bool
    {
        if (!isset($map[$key])) {
            return $default;
        }
        $val = $map[$key];

        return $val === '1' || $val === 'true' || $val === 'on';
    }

    public function num(array $map, string $key, int $default = 0): int
    {
        if (!isset($map[$key]) || !is_numeric($map[$key])) {
            return $default;
        }

        return (int) $map[$key];
    }

    public function str(array $map, string $key, string $default = ''): string
    {
        return isset($map[$key]) && is_string($map[$key]) ? $map[$key] : $default;
    }
}
