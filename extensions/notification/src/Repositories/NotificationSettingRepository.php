<?php

declare(strict_types=1);

namespace Extensions\Notification\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Notification\Entities\NotificationSetting;
use Extensions\Notification\Enums\NotificationColumn;

final class NotificationSettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return NotificationSetting::class;
    }

    public function getMap(): array
    {
        $map = [];
        foreach ($this->findAll() as $row) {
            if ($row instanceof NotificationSetting) {
                $map[$row->settingKey()] = $row->settingValue();
            }
        }

        return $map;
    }

    public function str(array $map, string $key, string $default): string
    {
        $val = $map[$key] ?? null;

        return is_string($val) && $val !== '' ? $val : $default;
    }

    public function num(array $map, string $key, int $default): int
    {
        $val = $map[$key] ?? null;

        return is_numeric($val) ? (int) $val : $default;
    }

    public function upsert(string $key, string $value): NotificationSetting
    {
        $existing = $this->query()->where(NotificationColumn::SETTING_KEY, $key)->first();
        if ($existing instanceof NotificationSetting) {
            $existing->fill([NotificationColumn::SETTING_VALUE->value => $value]);

            return $existing->save();
        }

        return (new NotificationSetting([
            NotificationColumn::SETTING_KEY->value => $key,
            NotificationColumn::SETTING_VALUE->value => $value,
        ]))->save();
    }
}

