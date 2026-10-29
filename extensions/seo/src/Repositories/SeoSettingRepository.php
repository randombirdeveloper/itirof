<?php

declare(strict_types=1);

namespace Extensions\Seo\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Seo\Entities\SeoSetting;
use Extensions\Seo\Enums\SeoColumn;

final class SeoSettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return SeoSetting::class;
    }

    public function getMap(): array
    {
        $map = [];
        foreach ($this->findAll() as $row) {
            if ($row instanceof SeoSetting) {
                $map[$row->key()] = $row->value();
            }
        }

        return $map;
    }

    public function str(array $map, string $key, string $default = ''): string
    {
        $val = $map[$key] ?? null;

        return is_string($val) && $val !== '' ? $val : $default;
    }

    public function num(array $map, string $key, int $default = 0): int
    {
        $val = $map[$key] ?? null;

        return is_numeric($val) ? (int) $val : $default;
    }

    public function bool(array $map, string $key, bool $default = true): bool
    {
        $val = $map[$key] ?? null;

        return $val !== null ? (bool) $val : $default;
    }

    public function upsert(string $key, string $value): SeoSetting
    {
        $existing = $this->query()->where(SeoColumn::SETTING_KEY, $key)->first();
        if ($existing instanceof SeoSetting) {
            $existing->fill([SeoColumn::SETTING_VALUE->value => $value]);

            return $existing->save();
        }

        return (new SeoSetting([
            SeoColumn::SETTING_KEY->value => $key,
            SeoColumn::SETTING_VALUE->value => $value,
        ]))->save();
    }
}
