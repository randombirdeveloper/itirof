<?php

declare(strict_types=1);

namespace Extensions\Franchise\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Franchise\Entities\FranchiseSetting;
use Extensions\Franchise\Enums\FranchiseColumn;

final class FranchiseSettingRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return FranchiseSetting::class;
    }

    public function getValue(string $key, string $default = ''): string
    {
        $row = $this->query()->where(FranchiseColumn::SETTING_KEY, $key)->first();

        return $row instanceof FranchiseSetting ? $row->settingValue() : $default;
    }

    public function setValue(string $key, string $value): void
    {
        $existing = $this->query()->where(FranchiseColumn::SETTING_KEY, $key)->first();
        if ($existing instanceof FranchiseSetting) {
            $existing->set(FranchiseColumn::SETTING_VALUE, $value);
            $existing->save();

            return;
        }

        (new FranchiseSetting([
            FranchiseColumn::SETTING_KEY->value => $key,
            FranchiseColumn::SETTING_VALUE->value => $value,
        ]))->save();
    }
}
