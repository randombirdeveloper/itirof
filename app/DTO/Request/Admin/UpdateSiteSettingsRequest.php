<?php

declare(strict_types=1);

namespace App\DTO\Request\Admin;

use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\ThemeAccentPalette;
use App\Enums\ThemeColumnLayout;
use App\Enums\ThemeFontStyle;
use App\Enums\ThemeNavigationStyle;
use App\Enums\ThemeSurfaceMode;
use App\Exceptions\ValidationException;

final readonly class UpdateSiteSettingsRequest
{
    public function __construct(
        public string $site_name = 'itirof',
        public string $logo_text = 'itirof',
        public string $slogan = '',
        public string $site_url = '',
        public bool $multilingual_enabled = true,
        public bool $multilingual_content = true,
        public Locale $default_locale = Locale::EN,
        public bool $demo_mode = false,
        public ThemeSurfaceMode $mode = ThemeSurfaceMode::LIGHT,
        public ThemeAccentPalette $accent = ThemeAccentPalette::CRIMSON,
        public ThemeFontStyle $font = ThemeFontStyle::DYNAMIC,
        public ThemeNavigationStyle $nav = ThemeNavigationStyle::HEADER,
        public ThemeColumnLayout $columns = ThemeColumnLayout::DOUBLE,
    ) {
        $name = trim($this->site_name);
        if ($name === '' || mb_strlen($name) > 64) {
            throw new ValidationException(['site_name' => [LangKey::VALIDATION_REQUIRED->value]]);
        }
        $logo = trim($this->logo_text);
        if ($logo === '' || mb_strlen($logo) > 64) {
            throw new ValidationException(['logo_text' => [LangKey::VALIDATION_REQUIRED->value]]);
        }
        if (mb_strlen($this->slogan) > 160) {
            throw new ValidationException(['slogan' => [LangKey::VALIDATION_MAX_LENGTH->value]]);
        }
        $url = trim($this->site_url);
        if ($url !== '') {
            if (mb_strlen($url) > 255) {
                throw new ValidationException(['site_url' => [LangKey::VALIDATION_MAX_LENGTH->value]]);
            }
            if (!filter_var($url, FILTER_VALIDATE_URL) || (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://'))) {
                throw new ValidationException(['site_url' => [LangKey::VALIDATION_REQUIRED->value]]);
            }
        }
    }
}
