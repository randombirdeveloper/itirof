<?php

declare(strict_types=1);

namespace Extensions\Backup\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Backup\Entities\BackupSetting;
use Extensions\Backup\Enums\BackupColumn;

final class BackupSettingRepository extends BaseRepository
{
    private static ?array $mapCache = null;

    protected function entityClass(): string
    {
        return BackupSetting::class;
    }

    public static function clearCache(): void
    {
        self::$mapCache = null;
    }

    public function allKeyValue(): array
    {
        if (self::$mapCache !== null) {
            return self::$mapCache;
        }

        $map = [];
        foreach ($this->query()->findAll() as $row) {
            if ($row instanceof BackupSetting) {
                $map[$row->settingKey()] = $row->settingValue();
            }
        }

        return self::$mapCache = $map;
    }

    public function upsert(string $key, string $value): BackupSetting
    {
        self::clearCache();
        $existing = $this->query()
            ->where(BackupColumn::SETTING_KEY, $key)
            ->first();
        if ($existing instanceof BackupSetting) {
            $existing->fill([BackupColumn::SETTING_VALUE->value => $value]);

            return $existing->save();
        }

        $entity = (new BackupSetting())->fill([
            BackupColumn::SETTING_KEY->value => $key,
            BackupColumn::SETTING_VALUE->value => $value,
        ]);

        return $entity->save();
    }
}
