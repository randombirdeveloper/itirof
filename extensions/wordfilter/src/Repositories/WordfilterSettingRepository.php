<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Wordfilter\Entities\WordfilterSetting;
use Extensions\Wordfilter\Enums\WordfilterColumn;

final class WordfilterSettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return WordfilterSetting::class;
    }

    public function getMap(): array
    {
        $map = [];
        foreach ($this->query()->findAll() as $entity) {
            if ($entity instanceof WordfilterSetting) {
                $key = $entity->settingKey();
                if ($key !== '') {
                    $map[$key] = $entity->settingValue();
                }
            }
        }

        return $map;
    }

    public function upsert(string $key, string $value): WordfilterSetting
    {
        $existing = $this->query()
            ->where(WordfilterColumn::SETTING_KEY, $key)
            ->first();

        if ($existing instanceof WordfilterSetting) {
            $existing->fill([WordfilterColumn::SETTING_VALUE->value => $value]);

            return $existing->save();
        }

        $setting = new WordfilterSetting([
            WordfilterColumn::SETTING_KEY->value => $key,
            WordfilterColumn::SETTING_VALUE->value => $value,
            WordfilterColumn::VERSION->value => 1,
        ]);

        return $setting->save();
    }
}
