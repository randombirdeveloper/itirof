<?php

declare(strict_types=1);

namespace Extensions\Ship\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Ship\Entities\ShipSetting;
use Extensions\Ship\Enums\ShipColumn;

final class ShipSettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return ShipSetting::class;
    }

    public function getMap(): array
    {
        $map = [];
        foreach (ShipSetting::query()->limit(50)->findAll() as $row) {
            if ($row instanceof ShipSetting) {
                $map[$row->settingKey()] = $row->settingValue();
            }
        }

        return $map;
    }

    public function str(array $map, string $key, string $default): string
    {
        $val = $map[$key] ?? null;

        return is_string($val) ? $val : $default;
    }

    public function upsert(string $key, string $value): void
    {
        $existing = ShipSetting::where(ShipColumn::SETTING_KEY, $key)->first();
        if ($existing instanceof ShipSetting) {
            $existing->fill([ShipColumn::SETTING_VALUE->value => $value]);
            $existing->save();

            return;
        }
        (new ShipSetting([
            ShipColumn::SETTING_KEY->value => $key,
            ShipColumn::SETTING_VALUE->value => $value,
            ShipColumn::VERSION->value => 1,
        ]))->save();
    }
}
