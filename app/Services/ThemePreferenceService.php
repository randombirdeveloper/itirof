<?php

declare(strict_types=1);

namespace App\Services;

use App\Cache\FileCache;
use App\Config\ConfigRepository;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ThemePreferenceServiceInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\Request\Admin\UpdateThemeSettingsRequest;
use App\DTO\Response\AdminActionResponse;
use App\Enums\CacheKey;
use App\Enums\ConfigKey;
use App\Enums\SecurityEvent;
use App\Enums\ThemeAccentPalette;
use App\Enums\ThemeColumnLayout;
use App\Enums\ThemeCookieKey;
use App\Enums\ThemeFontStyle;
use App\Enums\ThemeNavigationStyle;
use App\Enums\ThemeSurfaceMode;
use App\I18n\Translator;

final class ThemePreferenceService implements ThemePreferenceServiceInterface
{
    private const string CACHE_IDENTIFIER = 'defaults';

    private ?array $requestCookies = null;
    private ?array $defaultsCache = null;

    public function __construct(
        private readonly ConfigInterface $config = new ConfigRepository(),
        private readonly CacheStoreInterface $cache = new FileCache(),
        private readonly TranslatorInterface $translator = new Translator(),
        private readonly AuditLoggerInterface $auditLogger = new AuditLogger(),
        private readonly ?AuthServiceInterface $auth = null,
    ) {}

    public function setRequestCookies(array $cookies): void
    {
        $this->requestCookies = $cookies;
    }

    public function defaults(): array
    {
        if ($this->defaultsCache !== null) {
            return $this->defaultsCache;
        }
        $configured = $this->config->getArray(ConfigKey::VIEW_THEME_DEFAULTS);
        $cached = $this->cache->getScoped(CacheKey::THEME_SETTINGS, self::CACHE_IDENTIFIER);
        $source = is_array($cached) ? array_merge($configured, $cached) : $configured;

        return $this->defaultsCache = $this->normalizeState($source);
    }

    public function resolve(?array $cookies = null): array
    {
        $defaults = $this->defaults();
        $cookieSource = $cookies ?? $this->requestCookies ?? $_COOKIE;

        $rawMode = $cookieSource[ThemeCookieKey::MODE->value] ?? null;
        $rawAccent = $cookieSource[ThemeCookieKey::ACCENT->value] ?? null;
        $rawFont = $cookieSource[ThemeCookieKey::FONT->value] ?? null;
        $rawNav = $cookieSource[ThemeCookieKey::NAV->value] ?? null;
        $rawColumns = $cookieSource[ThemeCookieKey::COLUMNS->value] ?? null;

        return [
            'mode' => (is_string($rawMode) ? ThemeSurfaceMode::tryFrom($rawMode)?->value : null) ?? $defaults['mode'],
            'accent' => (is_string($rawAccent) ? ThemeAccentPalette::tryFrom($rawAccent)?->value : null) ?? $defaults['accent'],
            'font' => (is_string($rawFont) ? ThemeFontStyle::tryFrom($rawFont)?->value : null) ?? $defaults['font'],
            'nav' => (is_string($rawNav) ? ThemeNavigationStyle::tryFrom($rawNav)?->value : null) ?? $defaults['nav'],
            'columns' => (is_string($rawColumns) ? ThemeColumnLayout::tryFrom($rawColumns)?->value : null) ?? $defaults['columns'],
            'multilingual_content' => (bool) ($defaults['multilingual_content'] ?? true),
        ];
    }

    public function optionsForAdmin(): array
    {
        return [
            'modes' => $this->mapEnumOptions(ThemeSurfaceMode::cases()),
            'accents' => $this->mapEnumOptions(ThemeAccentPalette::cases()),
            'fonts' => $this->mapEnumOptions(ThemeFontStyle::cases()),
            'navs' => $this->mapEnumOptions(ThemeNavigationStyle::cases()),
            'columns' => $this->mapEnumOptions(ThemeColumnLayout::cases()),
            'multilingual' => [
                '1' => $this->translator->get('theme.admin.multilingual_enabled'),
                '0' => $this->translator->get('theme.admin.multilingual_disabled'),
            ],
        ];
    }

    public function updateDefaults(UpdateThemeSettingsRequest $request, ?string $ip = null): AdminActionResponse
    {
        $payload = [
            'mode' => $request->mode->value,
            'accent' => $request->accent->value,
            'font' => $request->font->value,
            'nav' => $request->nav->value,
            'columns' => $request->columns->value,
            'multilingual_content' => $request->multilingual_content,
        ];

        $this->config->set(ConfigKey::VIEW_THEME_DEFAULTS, $payload);
        $this->cache->setScoped(CacheKey::THEME_SETTINGS, self::CACHE_IDENTIFIER, $payload, 31536000);
        $this->defaultsCache = null;

        $actorId = $this->auth?->currentUser()?->id();
        $this->auditLogger->record(
            SecurityEvent::EXTENSION_ACTION,
            $actorId,
            ['action' => 'theme.settings.update', 'defaults' => $payload],
            $ip,
        );

        return new AdminActionResponse('theme.settings.update', 'default');
    }

    private function normalizeState(array $source): array
    {
        $mode = is_string($source['mode'] ?? null) ? ThemeSurfaceMode::tryFrom($source['mode']) : null;
        $accent = is_string($source['accent'] ?? null) ? ThemeAccentPalette::tryFrom($source['accent']) : null;
        $font = is_string($source['font'] ?? null) ? ThemeFontStyle::tryFrom($source['font']) : null;
        $nav = is_string($source['nav'] ?? null) ? ThemeNavigationStyle::tryFrom($source['nav']) : null;
        $columns = is_string($source['columns'] ?? null) ? ThemeColumnLayout::tryFrom($source['columns']) : null;
        $rawMulti = $source['multilingual_content'] ?? true;
        $multilingual = is_bool($rawMulti) ? $rawMulti : !in_array((string) (is_scalar($rawMulti) ? $rawMulti : '1'), ['0', 'false'], true);

        return [
            'mode' => $mode !== null ? $mode->value : ThemeSurfaceMode::LIGHT->value,
            'accent' => $accent !== null ? $accent->value : ThemeAccentPalette::CRIMSON->value,
            'font' => $font !== null ? $font->value : ThemeFontStyle::DYNAMIC->value,
            'nav' => $nav !== null ? $nav->value : ThemeNavigationStyle::HEADER->value,
            'columns' => $columns !== null ? $columns->value : ThemeColumnLayout::DOUBLE->value,
            'multilingual_content' => $multilingual,
        ];
    }

    private function mapEnumOptions(array $cases): array
    {
        $options = [];
        foreach ($cases as $case) {
            if (
                $case instanceof ThemeSurfaceMode
                || $case instanceof ThemeAccentPalette
                || $case instanceof ThemeFontStyle
                || $case instanceof ThemeNavigationStyle
                || $case instanceof ThemeColumnLayout
            ) {
                $options[$case->value] = $this->translator->get($case->label());
            }
        }

        return $options;
    }
}
