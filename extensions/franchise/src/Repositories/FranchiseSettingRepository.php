<?php

declare(strict_types=1);

namespace Extensions\Franchise\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Franchise\Entities\FranchiseSetting;
use Extensions\Franchise\Enums\FranchiseColumn;

final class FranchiseSettingRepository extends BaseRepository
{
    private ?array $cachedMap = null;

    protected function entityClass(): string
    {
        return FranchiseSetting::class;
    }

    public function allAsMap(): array
    {
        if ($this->cachedMap !== null) {
            return $this->cachedMap;
        }

        $map = [];
        foreach ($this->findAll() as $row) {
            if ($row instanceof FranchiseSetting) {
                $map[$row->settingKey()] = $row->settingValue();
            }
        }

        return $this->cachedMap = $map;
    }

    public function getValue(string $key, string $default = ''): string
    {
        $map = $this->allAsMap();

        return is_string($map[$key] ?? null) ? $map[$key] : $default;
    }

    public function setValue(string $key, string $value): void
    {
        $existing = $this->query()->where(FranchiseColumn::SETTING_KEY, $key)->first();
        if ($existing instanceof FranchiseSetting) {
            $existing->set(FranchiseColumn::SETTING_VALUE, $value);
            $existing->save();
            if ($this->cachedMap !== null) {
                $this->cachedMap[$key] = $value;
            }

            return;
        }

        (new FranchiseSetting([
            FranchiseColumn::SETTING_KEY->value => $key,
            FranchiseColumn::SETTING_VALUE->value => $value,
        ]))->save();

        if ($this->cachedMap !== null) {
            $this->cachedMap[$key] = $value;
        }
    }
}
