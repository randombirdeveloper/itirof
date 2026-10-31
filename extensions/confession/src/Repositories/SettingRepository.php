<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Entities\EntityCollection;
use App\Enums\Locale;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\Setting;
use Extensions\Confession\Entities\SettingTranslation;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionRelation;

final class SettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Setting::class;
    }

    public function findAllWithTranslations(): EntityCollection
    {
        return $this->query()->with([ConfessionRelation::TRANSLATIONS])->findAll();
    }

    public function findGroupMap(string $groupKey, Locale $locale): array
    {
        $settings = $this->query()
            ->where(ConfessionColumn::GROUP_KEY, $groupKey)
            ->with([ConfessionRelation::TRANSLATIONS])
            ->findAll();

        $map = [];
        foreach ($settings as $setting) {
            if (!$setting instanceof Setting) {
                continue;
            }
            $map[$setting->keyName()] = $this->resolveValue($setting, $locale);
        }

        return $map;
    }

    public function findAllMap(Locale $locale): array
    {
        $settings = $this->findAllWithTranslations();
        $map = [];
        foreach ($settings as $setting) {
            if (!$setting instanceof Setting) {
                continue;
            }
            $map[$setting->keyName()] = $this->resolveValue($setting, $locale);
        }

        return $map;
    }

    public function resolveValue(Setting $setting, Locale $locale): string
    {
        $translations = $setting->relation(ConfessionRelation::TRANSLATIONS);
        if (!$translations instanceof EntityCollection) {
            return '';
        }

        $fallback = '';
        foreach ($translations as $tr) {
            if (!$tr instanceof SettingTranslation) {
                continue;
            }
            if ($tr->locale() === $locale->value && $tr->valueText() !== '') {
                return str_replace('itrifo', 'itirof', $tr->valueText());
            }
            if ($tr->locale() === Locale::EN->value || $fallback === '') {
                $fallback = $tr->valueText();
            }
        }

        return str_replace('itrifo', 'itirof', $fallback);
    }

    public function findByKeyName(string $keyName): ?Setting
    {
        $entity = $this->query()
            ->where(ConfessionColumn::KEY_NAME, $keyName)
            ->with([ConfessionRelation::TRANSLATIONS])
            ->first();

        return $entity instanceof Setting ? $entity : null;
    }

    public function save(Setting $setting): Setting
    {
        return $setting->save();
    }
}
