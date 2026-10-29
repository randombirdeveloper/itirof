<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Repositories;

use App\Repositories\BaseRepository;
use Extensions\TwoFactor\Entities\TwoFactorSetting;
use Extensions\TwoFactor\Enums\TwoFactorColumn;

final class TwoFactorSettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return TwoFactorSetting::class;
    }

    public function allKeyValue(): array
    {
        $map = [];
        foreach ($this->query()->findAll() as $row) {
            if ($row instanceof TwoFactorSetting) {
                $map[$row->settingKey()] = $row->settingValue();
            }
        }

        return $map;
    }

    public function upsert(string $key, string $value): TwoFactorSetting
    {
        $existing = $this->query()
            ->where(TwoFactorColumn::SETTING_KEY, $key)
            ->first();
        if ($existing instanceof TwoFactorSetting) {
            $existing->fill([TwoFactorColumn::SETTING_VALUE->value => $value]);

            return $existing->save();
        }

        $entity = (new TwoFactorSetting())->fill([
            TwoFactorColumn::SETTING_KEY->value => $key,
            TwoFactorColumn::SETTING_VALUE->value => $value,
        ]);

        return $entity->save();
    }
}
