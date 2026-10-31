<?php

declare(strict_types=1);

namespace Extensions\Feed\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Feed\Entities\FeedSetting;
use Extensions\Feed\Enums\FeedColumn;

final class FeedSettingRepository extends BaseRepository
{
    private static ?array $mapCache = null;

    protected function entityClass(): string
    {
        return FeedSetting::class;
    }

    public static function clearCache(): void
    {
        self::$mapCache = null;
    }

    public function getMap(): array
    {
        if (self::$mapCache !== null) {
            return self::$mapCache;
        }

        $all = $this->query()->findAll();
        $map = [];
        foreach ($all->all() as $row) {
            if ($row instanceof FeedSetting) {
                $map[$row->key()] = $row->value() ?? '';
            }
        }

        if ($map === []) {
            $defaults = [
                'rss_enabled' => '1',
                'json_feed_enabled' => '1',
                'og_image_enabled' => '1',
                'feed_limit' => '50',
                'feed_cache_ttl' => '300',
                'feed_title' => 'Latest Confessions',
                'feed_description' => 'Community confessions and stories',
            ];
            foreach ($defaults as $k => $v) {
                $this->upsert($k, $v);
                $map[$k] = $v;
            }
        }

        return self::$mapCache = $map;
    }

    public function upsert(string $key, ?string $value): FeedSetting
    {
        self::clearCache();
        $existing = $this->query()->where(FeedColumn::SETTING_KEY, $key)->first();
        if ($existing instanceof FeedSetting) {
            $existing->set(FeedColumn::VALUE, $value);

            return $existing->save();
        }

        $setting = new FeedSetting([
            FeedColumn::SETTING_KEY->value => $key,
            FeedColumn::VALUE->value => $value,
        ]);

        return $setting->save();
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

    public function string(array $map, string $key, string $default = ''): string
    {
        return isset($map[$key]) && is_string($map[$key]) && $map[$key] !== '' ? $map[$key] : $default;
    }
}
