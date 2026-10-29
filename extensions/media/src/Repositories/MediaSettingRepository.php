<?php

declare(strict_types=1);

namespace Extensions\Media\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Media\Entities\MediaSetting;
use Extensions\Media\Enums\MediaColumn;

final class MediaSettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return MediaSetting::class;
    }

    public function getMap(): array
    {
        $map = [];
        foreach ($this->findAll() as $row) {
            if ($row instanceof MediaSetting) {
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

    public function upsert(string $key, string $value): MediaSetting
    {
        $existing = $this->query()->where(MediaColumn::SETTING_KEY, $key)->first();
        if ($existing instanceof MediaSetting) {
            $existing->fill([MediaColumn::SETTING_VALUE->value => $value]);

            return $existing->save();
        }

        return (new MediaSetting([
            MediaColumn::SETTING_KEY->value => $key,
            MediaColumn::SETTING_VALUE->value => $value,
        ]))->save();
    }
}

