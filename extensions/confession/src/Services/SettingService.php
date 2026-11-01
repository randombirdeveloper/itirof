<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Config\ConfigRepository;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CacheKey;
use App\Enums\ConfigKey;
use App\Enums\Locale;
use Extensions\Confession\Entities\Setting;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Repositories\SettingRepository;
use Extensions\Confession\Repositories\SettingTranslationRepository;
use Throwable;

final readonly class SettingService
{
    public const string KEY_REQUIRE_APPROVAL = 'moderation.require_approval';
    private const string CACHE_ID_PREFIX = 'cf_settings_map_';

    public function __construct(
        private SettingRepository $settings,
        private TranslatorInterface $translator,
        private CacheStoreInterface $cache,
        private SettingTranslationRepository $translations = new SettingTranslationRepository(),
        private ?ErrorHandlerInterface $errorHandler = null,
        private ConfigInterface $config = new ConfigRepository(),
        private ?HookDispatcherInterface $hooks = null,
    ) {}

    public function all(?Locale $locale = null): array
    {
        $activeLocale = $locale ?? $this->translator->locale();
        $cacheId = self::CACHE_ID_PREFIX . $activeLocale->value;
        $cached = $this->cache->getScoped(CacheKey::VIEW, $cacheId);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $map = $this->settings->findAllMap($activeLocale);
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);

            return [];
        }

        if ($map !== []) {
            $this->cache->setScoped(CacheKey::VIEW, $cacheId, $map);
        }

        return $map;
    }

    public function get(string $key, string $default = '', ?Locale $locale = null): string
    {
        $map = $this->all($locale);
        $val = $map[$key] ?? null;

        return is_string($val) && $val !== '' ? $val : $default;
    }

    public function isModerationRequired(): bool
    {
        return $this->get(self::KEY_REQUIRE_APPROVAL, '0', Locale::TR) === '1'
            || $this->get(self::KEY_REQUIRE_APPROVAL, '0', Locale::EN) === '1';
    }

    public function appealFieldConfig(?Locale $locale = null): array
    {
        $map = $this->all($locale);

        return [
            'show_target_type' => ($map['appeal.show_target_type'] ?? '0') === '1',
            'show_urgency' => ($map['appeal.show_urgency'] ?? '0') === '1',
            'show_requested_action' => ($map['appeal.show_requested_action'] ?? '0') === '1',
            'show_applicant_details' => ($map['appeal.show_applicant_details'] ?? '0') === '1',
            'show_contact_extras' => ($map['appeal.show_contact_extras'] ?? '0') === '1',
            'show_evidence_fields' => ($map['appeal.show_evidence_fields'] ?? '0') === '1',
            'show_good_faith' => ($map['appeal.show_good_faith'] ?? '0') === '1',
        ];
    }

    public function set(string $keyName, string $valueText, ?Locale $locale = null, string $groupKey = 'general'): Setting
    {
        $setting = $this->settings->findByKeyName($keyName);
        if ($setting === null) {
            $setting = $this->settings->save(new Setting([
                ConfessionColumn::GROUP_KEY->value => $groupKey,
                ConfessionColumn::KEY_NAME->value => $keyName,
                ConfessionColumn::VALUE_TYPE->value => 'string',
                ConfessionColumn::IS_TRANSLATABLE->value => $locale !== null ? 1 : 0,
            ]));
        }

        $settingId = $setting->id() ?? 0;
        if ($settingId > 0) {
            $locales = $locale !== null ? [$locale] : Locale::cases();
            foreach ($locales as $loc) {
                $this->translations->upsertTranslation($settingId, $loc->value, $valueText);
            }
        }

        $this->flushViewCache();

        return $setting;
    }

    public function flushViewCache(): void
    {
        foreach (Locale::cases() as $loc) {
            $this->cache->deleteScoped(CacheKey::VIEW, self::CACHE_ID_PREFIX . $loc->value);
        }
        $this->cache->incrementScoped(CacheKey::VIEW, 'cf_data_epoch', 86400);
        $this->hooks?->dispatch('content.changed');
    }

    public function generateOpToken(int $confessionId): string
    {
        $rawKey = trim($this->config->getString(ConfigKey::APP_KEY, ''));
        $signingKey = hash_hkdf('sha256', $rawKey !== '' ? $rawKey : 'itirof-op-token-v1', 32, 'itirof-op-token-v1');

        return hash_hmac('sha256', 'cf_op:' . $confessionId, $signingKey);
    }

    public function verifyOpToken(int $confessionId, string $token): bool
    {
        $clean = trim($token);

        return $clean !== '' && hash_equals($this->generateOpToken($confessionId), $clean);
    }
}
