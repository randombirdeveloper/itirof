<?php

declare(strict_types=1);

namespace Extensions\Performance\Repositories;

use App\Contracts\CacheStoreInterface;
use App\Contracts\ConnectionInterface;
use App\Repositories\BaseRepository;
use Extensions\Performance\Entities\PerformanceSetting;
use Extensions\Performance\Enums\PerformanceColumn;

final class PerformanceSettingRepository extends BaseRepository
{
    private static ?array $mapCache = null;

    public function __construct(
        ?ConnectionInterface $connection = null,
        private readonly ?CacheStoreInterface $cache = null,
    ) {
        parent::__construct($connection);
    }

    protected function entityClass(): string
    {
        return PerformanceSetting::class;
    }

    public function getMap(): array
    {
        if (self::$mapCache !== null) {
            return self::$mapCache;
        }

        if ($this->cache !== null) {
            $cached = $this->cache->get('pf_settings_map');
            if (is_array($cached)) {
                return self::$mapCache = $cached;
            }
        }

        $all = $this->query()->findAll();
        $map = [];
        foreach ($all->all() as $row) {
            if ($row instanceof PerformanceSetting) {
                $map[$row->key()] = $row->value() ?? '';
            }
        }

        if ($map === []) {
            $defaults = [
                'page_cache_enabled' => '1',
                'page_cache_ttl' => '3600',
                'speculation_rules_enabled' => '1',
                'speculation_mode' => 'moderate',
                'web_vitals_enabled' => '1',
                'cache_version' => '1',
                'cache_hits' => '0',
                'cache_misses' => '0',
            ];
            foreach ($defaults as $k => $v) {
                $this->upsert($k, $v);
                $map[$k] = $v;
            }
        }

        if ($this->cache !== null) {
            $this->cache->set('pf_settings_map', $map, 3600);
        }

        return self::$mapCache = $map;
    }

    public function clearCache(): void
    {
        self::$mapCache = null;
        $this->cache?->delete('pf_settings_map');
    }

    public function upsert(string $key, ?string $value): PerformanceSetting
    {
        $this->clearCache();
        $existing = $this->query()->where(PerformanceColumn::SETTING_KEY, $key)->first();
        if ($existing instanceof PerformanceSetting) {
            $existing->set(PerformanceColumn::SETTING_VALUE, $value);

            return $existing->save();
        }

        $setting = new PerformanceSetting([
            PerformanceColumn::SETTING_KEY->value => $key,
            PerformanceColumn::SETTING_VALUE->value => $value,
        ]);

        return $setting->save();
    }

    public function increment(string $key): void
    {
        $this->clearCache();
        $this->query()->where(PerformanceColumn::SETTING_KEY, $key)->increment(PerformanceColumn::SETTING_VALUE);
    }

    public function bool(array $map, string $key, bool $default = false): bool
    {
        if (!isset($map[$key])) {
            return $default;
        }
        $val = $map[$key];

        return $val === '1' || $val === 'true' || $val === 'on';
    }

    public function num(array $map, string $key, int $default = 0): int
    {
        if (!isset($map[$key]) || !is_numeric($map[$key])) {
            return $default;
        }

        return (int) $map[$key];
    }

    public function str(array $map, string $key, string $default = ''): string
    {
        return isset($map[$key]) && is_string($map[$key]) ? $map[$key] : $default;
    }
}
