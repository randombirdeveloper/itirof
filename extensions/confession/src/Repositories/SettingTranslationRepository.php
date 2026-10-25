<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\SettingTranslation;
use Extensions\Confession\Enums\ConfessionColumn;

final class SettingTranslationRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return SettingTranslation::class;
    }

    public function upsertTranslation(int $settingId, string $locale, string $valueText): SettingTranslation
    {
        $existing = $this->query()
            ->where(ConfessionColumn::SETTING_ID, $settingId)
            ->where(ConfessionColumn::LOCALE, $locale)
            ->first();

        if ($existing instanceof SettingTranslation) {
            $existing->set(ConfessionColumn::VALUE_TEXT, $valueText);

            return $existing->save();
        }

        return (new SettingTranslation([
            ConfessionColumn::SETTING_ID->value => $settingId,
            ConfessionColumn::LOCALE->value => $locale,
            ConfessionColumn::VALUE_TEXT->value => $valueText,
        ]))->save();
    }

    public function save(SettingTranslation $translation): SettingTranslation
    {
        return $translation->save();
    }
}
