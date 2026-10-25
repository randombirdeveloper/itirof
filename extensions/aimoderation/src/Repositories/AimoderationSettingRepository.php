<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Aimoderation\Entities\AimoderationSetting;
use Extensions\Aimoderation\Enums\AimoderationColumn;

final class AimoderationSettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return AimoderationSetting::class;
    }

    public function getMap(): array
    {
        $map = [];
        foreach ($this->query()->findAll() as $entity) {
            if ($entity instanceof AimoderationSetting) {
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

    public function upsert(string $key, string $value): AimoderationSetting
    {
        $existing = $this->query()
            ->where(AimoderationColumn::SETTING_KEY, $key)
            ->first();

        if ($existing instanceof AimoderationSetting) {
            $existing->fill([AimoderationColumn::SETTING_VALUE->value => $value]);

            return $existing->save();
        }

        $setting = new AimoderationSetting([
            AimoderationColumn::SETTING_KEY->value => $key,
            AimoderationColumn::SETTING_VALUE->value => $value,
            AimoderationColumn::VERSION->value => 1,
        ]);

        return $setting->save();
    }
}
