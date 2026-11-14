<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Cache\FileCache;
use App\Config\ConfigRepository;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\SiteSettingServiceInterface;
use App\Contracts\ThemePreferenceServiceInterface;
use App\DTO\Request\Admin\UpdateSiteSettingsRequest;
use App\DTO\Request\Admin\UpdateThemeSettingsRequest;
use App\DTO\Response\AdminActionResponse;
use App\Enums\CacheKey;
use App\Enums\ConfigKey;
use App\Enums\Locale;
use App\Enums\SecurityEvent;
use App\Enums\ThemeAccentPalette;
use App\Enums\ThemeColumnLayout;
use App\Enums\ThemeFontStyle;
use App\Enums\ThemeNavigationStyle;
use App\Enums\ThemeSurfaceMode;
use App\Services\AuditLogger;
use App\Services\ThemePreferenceService;

final class SiteSettingService implements SiteSettingServiceInterface
{
    private const string CACHE_IDENTIFIER = 'global';

    private ?array $memoryCache = null;

    public function __construct(
        private readonly ConfigInterface $config = new ConfigRepository(),
        private readonly CacheStoreInterface $cache = new FileCache(),
        private readonly AuditLoggerInterface $auditLogger = new AuditLogger(),
        private readonly ?AuthServiceInterface $auth = null,
        private readonly ThemePreferenceServiceInterface $themePreferences = new ThemePreferenceService(),
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return $all[$key] ?? $default;
    }

    public function all(): array
    {
        if ($this->memoryCache !== null) {
            return $this->memoryCache;
        }

        $cached = $this->cache->getScoped(CacheKey::SITE_SETTINGS, self::CACHE_IDENTIFIER);
        $source = is_array($cached) ? $cached : [];
        $themeDefaults = $this->themePreferences->defaults();

        $siteName = $this->asString($source['site_name'] ?? null, $this->config->getString(ConfigKey::APP_NAME, 'itirof'));
        $logoText = $this->asString($source['logo_text'] ?? null, $siteName);
        $slogan = $this->asString($source['slogan'] ?? null, 'Campus Community Platform');
        $multilingualEnabled = $this->asBool($source['multilingual_enabled'] ?? null, true);
        $themeContentDefault = is_bool($themeDefaults['multilingual_content'] ?? null) ? $themeDefaults['multilingual_content'] : true;
        $multilingualContent = $this->asBool($source['multilingual_content'] ?? null, $themeContentDefault);
        $rawLocale = $this->asString($source['default_locale'] ?? null, $this->config->getString(ConfigKey::APP_LOCALE, Locale::EN->value));
        $localeEnum = Locale::tryFrom($rawLocale);
        $defaultLocale = $localeEnum !== null ? $localeEnum->value : Locale::EN->value;
        $demoMode = $this->asBool($source['demo_mode'] ?? null, false);
        $defaultSiteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, \App\Config\FileConfig::SITE_URL)), '/');
        $siteUrl = $this->asString($source['site_url'] ?? null, $defaultSiteUrl);

        $mode = $this->asString($source['mode'] ?? null, $this->asString($themeDefaults['mode'] ?? null, ThemeSurfaceMode::LIGHT->value));
        $accent = $this->asString($source['accent'] ?? null, $this->asString($themeDefaults['accent'] ?? null, ThemeAccentPalette::CRIMSON->value));
        $font = $this->asString($source['font'] ?? null, $this->asString($themeDefaults['font'] ?? null, ThemeFontStyle::DYNAMIC->value));
        $nav = $this->asString($source['nav'] ?? null, $this->asString($themeDefaults['nav'] ?? null, ThemeNavigationStyle::HEADER->value));
        $columns = $this->asString($source['columns'] ?? null, $this->asString($themeDefaults['columns'] ?? null, ThemeColumnLayout::DOUBLE->value));

        return $this->memoryCache = [
            'site.name' => $siteName,
            'site_name' => $siteName,
            'site.brand_name' => $siteName,
            'site.logo_text' => $logoText,
            'logo_text' => $logoText,
            'site.slogan' => $slogan,
            'slogan' => $slogan,
            'site.url' => $siteUrl,
            'site_url' => $siteUrl,
            'multilingual_enabled' => $multilingualEnabled,
            'multilingual_content' => $multilingualContent,
            'default_locale' => $defaultLocale,
            'demo_mode' => $demoMode,
            'mode' => $mode,
            'accent' => $accent,
            'font' => $font,
            'nav' => $nav,
            'columns' => $columns,
        ];
    }

    public function updateSettings(UpdateSiteSettingsRequest $request, ?string $ip = null): AdminActionResponse
    {
        $siteUrl = rtrim(trim($request->site_url), '/');
        $payload = [
            'site_name' => $request->site_name,
            'logo_text' => $request->logo_text,
            'slogan' => $request->slogan,
            'site_url' => $siteUrl,
            'multilingual_enabled' => $request->multilingual_enabled,
            'multilingual_content' => $request->multilingual_content,
            'default_locale' => $request->default_locale->value,
            'demo_mode' => $request->demo_mode,
            'mode' => $request->mode->value,
            'accent' => $request->accent->value,
            'font' => $request->font->value,
            'nav' => $request->nav->value,
            'columns' => $request->columns->value,
        ];

        if ($siteUrl !== '') {
            $this->config->set(ConfigKey::SITE_URL, $siteUrl);
            $this->config->set(ConfigKey::APP_URL, $siteUrl);
        }

        $this->cache->setScoped(CacheKey::SITE_SETTINGS, self::CACHE_IDENTIFIER, $payload, 31536000);
        $this->memoryCache = null;

        $themeReq = new UpdateThemeSettingsRequest(
            mode: $request->mode,
            accent: $request->accent,
            font: $request->font,
            nav: $request->nav,
            columns: $request->columns,
            multilingual_content: $request->multilingual_content,
        );
        $this->themePreferences->updateDefaults($themeReq, $ip);

        $actorId = $this->auth?->currentUser()?->id();
        $this->auditLogger->record(
            SecurityEvent::EXTENSION_ACTION,
            $actorId,
            ['action' => 'site.settings.update', 'payload' => $payload],
            $ip,
        );

        return new AdminActionResponse('site.settings.update', 'global');
    }

    public function isDemoMode(): bool
    {
        return (bool) $this->get('demo_mode', false);
    }

    public function isMultilingualEnabled(): bool
    {
        return (bool) $this->get('multilingual_enabled', true);
    }

    private function asString(mixed $value, string $default): string
    {
        return is_scalar($value) ? (string) $value : $default;
    }

    private function asBool(mixed $value, bool $default): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_scalar($value)) {
            $str = strtolower((string) $value);

            return in_array($str, ['1', 'true', 'on', 'yes'], true);
        }

        return $default;
    }
}
