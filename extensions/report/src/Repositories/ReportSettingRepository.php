<?php

declare(strict_types=1);

namespace Extensions\Report\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Report\Entities\ReportSetting;
use Extensions\Report\Enums\ReportColumn;

final class ReportSettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return ReportSetting::class;
    }

    public function getMap(): array
    {
        $map = [];
        foreach ($this->query()->findAll() as $entity) {
            if ($entity instanceof ReportSetting) {
                $key = $entity->settingKey();
                if ($key !== '') {
                    $map[$key] = $entity->settingValue();
                }
            }
        }

        return $map;
    }

    public function str(array $map, string $key, string $default = ''): string
    {
        $val = $map[$key] ?? null;

        return is_string($val) ? $val : $default;
    }

    public function num(array $map, string $key, int $default = 0): int
    {
        $val = $map[$key] ?? null;

        return is_numeric($val) ? (int) $val : $default;
    }

    public function upsert(string $key, string $value): ReportSetting
    {
        $existing = $this->query()
            ->where(ReportColumn::SETTING_KEY, $key)
            ->first();

        if ($existing instanceof ReportSetting) {
            $existing->fill([ReportColumn::SETTING_VALUE->value => $value]);

            return $existing->save();
        }

        $setting = new ReportSetting([
            ReportColumn::SETTING_KEY->value => $key,
            ReportColumn::SETTING_VALUE->value => $value,
            ReportColumn::VERSION->value => 1,
        ]);

        return $setting->save();
    }
}
