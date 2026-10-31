<?php

declare(strict_types=1);

namespace App\DTO\Request;

use App\Attributes\Rule;
use App\Config\FileConfig;
use App\Enums\CacheDriver;
use App\Enums\Locale;
use App\Enums\RuleName;
use App\Enums\ThemeAccentPalette;
use App\Enums\ThemeColumnLayout;
use App\Enums\ThemeFontStyle;
use App\Enums\ThemeNavigationStyle;
use App\Enums\ThemeSurfaceMode;

final readonly class InstallPlatformRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED), Rule(RuleName::MIN_LENGTH, 2), Rule(RuleName::MAX_LENGTH, 120)]
        public string $admin_name = 'admin',
        #[Rule(RuleName::REQUIRED), Rule(RuleName::MIN_LENGTH, 3), Rule(RuleName::MAX_LENGTH, 190)]
        public string $admin_email = 'admin',
        #[Rule(RuleName::REQUIRED), Rule(RuleName::MIN_LENGTH, 5), Rule(RuleName::MAX_LENGTH, 255)]
        public string $admin_password = '',
        public Locale $admin_locale = Locale::TR,
        #[Rule(RuleName::MAX_LENGTH, 255)]
        public string $site_url = FileConfig::SITE_URL,
        public Locale $app_locale = Locale::TR,
        public CacheDriver $cache_driver = CacheDriver::FILE,
        #[Rule(RuleName::MAX_LENGTH, 20)]
        public string $db_driver = 'mysql',
        #[Rule(RuleName::MAX_LENGTH, 190)]
        public string $db_host = '127.0.0.1',
        #[Rule(RuleName::INTEGER), Rule(RuleName::POSITIVE)]
        public int $db_port = 3306,
        #[Rule(RuleName::MAX_LENGTH, 190)]
        public string $db_name = 'itirof',
        #[Rule(RuleName::MAX_LENGTH, 190)]
        public string $db_user = 'itirof_user',
        #[Rule(RuleName::MAX_LENGTH, 255)]
        public string $db_password = '',
        public ThemeSurfaceMode $theme_mode = ThemeSurfaceMode::LIGHT,
        public ThemeAccentPalette $theme_accent = ThemeAccentPalette::CRIMSON,
        public ThemeFontStyle $theme_font = ThemeFontStyle::DYNAMIC,
        public ThemeNavigationStyle $theme_nav = ThemeNavigationStyle::HEADER,
        public ThemeColumnLayout $theme_columns = ThemeColumnLayout::DOUBLE,
        #[Rule(RuleName::MAX_LENGTH, 64)]
        public string $active_theme = 'default',
        #[Rule(RuleName::MAX_LENGTH, 64)]
        public string $admin_theme = 'admin-default',
        public array $extensions = [],
        public bool $seed_database = false,
        public bool $write_env = false,
        public Locale $locale = Locale::TR,
    ) {}
}
