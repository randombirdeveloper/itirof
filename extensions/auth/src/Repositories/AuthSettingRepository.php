<?php

declare(strict_types=1);

namespace Extensions\Auth\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Auth\Entities\AuthSetting;
use Extensions\Auth\Enums\AuthColumn;

final class AuthSettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return AuthSetting::class;
    }

    public function getMap(): array
    {
        $map = [];
        foreach ($this->query()->findAll() as $entity) {
            if ($entity instanceof AuthSetting) {
                $key = $entity->settingKey();
                if ($key !== '') {
                    $map[$key] = $entity->settingValue();
                }
            }
        }

        return $map;
    }

    public function upsert(string $key, string $value): AuthSetting
    {
        $existing = $this->query()
            ->where(AuthColumn::SETTING_KEY, $key)
            ->first();

        if ($existing instanceof AuthSetting) {
            $existing->fill([AuthColumn::SETTING_VALUE->value => $value]);

            return $existing->save();
        }

        $setting = new AuthSetting([
            AuthColumn::SETTING_KEY->value => $key,
            AuthColumn::SETTING_VALUE->value => $value,
        ]);

        return $setting->save();
    }
}
