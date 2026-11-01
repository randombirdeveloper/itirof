<?php

declare(strict_types=1);

namespace App\DTO\Request\Admin;

use App\Enums\ThemeAccentPalette;
use App\Enums\ThemeColumnLayout;
use App\Enums\ThemeFontStyle;
use App\Enums\ThemeNavigationStyle;
use App\Enums\ThemeSurfaceMode;

final readonly class UpdateThemeSettingsRequest
{
    public function __construct(
        public ThemeSurfaceMode $mode = ThemeSurfaceMode::LIGHT,
        public ThemeAccentPalette $accent = ThemeAccentPalette::CRIMSON,
        public ThemeFontStyle $font = ThemeFontStyle::DYNAMIC,
        public ThemeNavigationStyle $nav = ThemeNavigationStyle::HEADER,
        public ThemeColumnLayout $columns = ThemeColumnLayout::DOUBLE,
        public bool $multilingual_content = true,
    ) {}
}
