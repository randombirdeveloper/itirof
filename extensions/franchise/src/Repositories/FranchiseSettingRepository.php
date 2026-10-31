<?php

declare(strict_types=1);

namespace Extensions\Franchise\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Franchise\Entities\FranchiseSetting;
use Extensions\Franchise\Enums\FranchiseColumn;

final class FranchiseSettingRepository extends BaseRepository
{
    private static ?array $cachedMap = null;

    protected function entityClass(): string
    {
        return FranchiseSetting::class;
    }

    public static function clearCache(): void
    {
        self::$cachedMap = null;
    }

    public function allAsMap(): array
    {
        if (self::$cachedMap !== null) {
            return self::$cachedMap;
        }

        $map = [];
        foreach ($this->findAll() as $row) {
            if ($row instanceof FranchiseSetting) {
                $map[$row->settingKey()] = $row->settingValue();
            }
        }

        if ($map === []) {
            $defaults = [
                'root_domain' => 'itirof.com',
                'network_mode' => 'general_hub',
                'allow_applications' => '1',
                'reserved_subdomains' => 'www,admin,yonetim,api,mail,cdn,assets,static,root,master,support,ns1,ns2,smtp,imap,pop,ftp,dev,staging,test',
                'wizard_completed' => '0',
            ];
            foreach ($defaults as $k => $v) {
                $this->setValue($k, $v);
                $map[$k] = $v;
            }
        }

        return self::$cachedMap = $map;
    }

    public function getValue(string $key, string $default = ''): string
    {
        $map = $this->allAsMap();

        return is_string($map[$key] ?? null) ? $map[$key] : $default;
    }

    public function setValue(string $key, string $value): void
    {
        self::clearCache();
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
