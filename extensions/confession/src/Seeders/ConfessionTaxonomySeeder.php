<?php

declare(strict_types=1);

namespace Extensions\Confession\Seeders;

use Extensions\Confession\Entities\AuthorRole;
use Extensions\Confession\Entities\AuthorRoleTranslation;
use Extensions\Confession\Entities\Category;
use Extensions\Confession\Entities\CategoryTranslation;
use Extensions\Confession\Entities\Setting;
use Extensions\Confession\Entities\SettingTranslation;
use Extensions\Confession\Entities\Tag;
use Extensions\Confession\Enums\ConfessionColumn;

final class ConfessionTaxonomySeeder
{
    public function seed(): array
    {
        $this->seedSettings();

        return [
            'categories' => $this->seedCategories(),
            'roles' => $this->seedAuthorRoles(),
            'tags' => $this->seedTags(),
        ];
    }

    private function seedSettings(): void
    {
        $rows = [
            ['branding', 'site.brand_name', 'İtiraf Pazarı', 'Confession Market'],
            ['branding', 'site.brand_subtitle', 'Sektörün Fısıltı Gazetesi', 'The Industry Whisper Gazette'],
            ['branding', 'site.footer_about', 'E-ticaret ekosistemindeki gerçek deneyimleri anonim ve güvenli biçimde paylaşma alanı.', 'An anonymous and safe space to share real experiences across the e-commerce ecosystem.'],
            ['branding', 'site.copyright', '© 2026 İtiraf Pazarı. Tüm hakları saklıdır.', '© 2026 Confession Market. All rights reserved.'],
            ['metrics', 'hero.stat_confessions', '14.8K+', '14.8K+'],
            ['metrics', 'hero.stat_anonymity', '%100', '100%'],
            ['metrics', 'hero.stat_active_readers', '2.4K', '2.4K'],
        ];

        foreach ($rows as [$group, $key, $trVal, $enVal]) {
            $setting = (new Setting([
                ConfessionColumn::GROUP_KEY->value => $group,
                ConfessionColumn::KEY_NAME->value => $key,
                ConfessionColumn::VALUE_TYPE->value => 'string',
                ConfessionColumn::IS_TRANSLATABLE->value => 1,
            ]))->save();

            $sid = $setting->id() ?? 0;
            (new SettingTranslation([
                ConfessionColumn::SETTING_ID->value => $sid,
                ConfessionColumn::LOCALE->value => 'tr',
                ConfessionColumn::VALUE_TEXT->value => $trVal,
            ]))->save();
            (new SettingTranslation([
                ConfessionColumn::SETTING_ID->value => $sid,
                ConfessionColumn::LOCALE->value => 'en',
                ConfessionColumn::VALUE_TEXT->value => $enVal,
            ]))->save();
        }
    }

    private function seedCategories(): array
    {
        $defs = [
            ['kargo-lojistik', 'icon-truck-fast', 'coral', 1, 'Kargo & Lojistik', 'Shipping & Logistics'],
            ['pazaryeri-komisyon', 'icon-percent', 'amber', 2, 'Pazaryeri & Komisyon', 'Marketplace & Commission'],
            ['musteri-iadeleri', 'icon-rotate-left', 'plum', 3, 'Müşteri İadeleri', 'Customer Returns'],
            ['depo-operasyon', 'icon-boxes-stacked', 'sage', 4, 'Depo & Operasyon', 'Warehouse & Operations'],
            ['reklam-algoritma', 'icon-chart-line', 'sky', 5, 'Reklam & Algoritma', 'Ads & Algorithm'],
        ];

        $map = [];
        foreach ($defs as [$slug, $icon, $accent, $pos, $trName, $enName]) {
            $cat = (new Category([
                ConfessionColumn::SLUG->value => $slug,
                ConfessionColumn::ICON_CLASS->value => $icon,
                ConfessionColumn::ACCENT_VARIANT->value => $accent,
                ConfessionColumn::POSITION->value => $pos,
                ConfessionColumn::IS_ACTIVE->value => 1,
            ]))->save();

            $cid = $cat->id() ?? 0;
            (new CategoryTranslation([
                ConfessionColumn::CATEGORY_ID->value => $cid,
                ConfessionColumn::LOCALE->value => 'tr',
                ConfessionColumn::NAME->value => $trName,
                ConfessionColumn::DESCRIPTION->value => $trName,
            ]))->save();
            (new CategoryTranslation([
                ConfessionColumn::CATEGORY_ID->value => $cid,
                ConfessionColumn::LOCALE->value => 'en',
                ConfessionColumn::NAME->value => $enName,
                ConfessionColumn::DESCRIPTION->value => $enName,
            ]))->save();
            $map[$slug] = $cat;
        }

        return $map;
    }

    private function seedAuthorRoles(): array
    {
        $defs = [
            ['pazaryeri-saticisi', 'icon-store', 1, 'Pazaryeri Satıcısı', 'Marketplace Seller'],
            ['kategori-uzmani', 'icon-user-tie', 2, 'Kategori Uzmanı', 'Category Specialist'],
            ['depo-sorumlusu', 'icon-helmet-safety', 3, 'Depo Sorumlusu', 'Warehouse Supervisor'],
            ['kurye-operasyon', 'icon-motorcycle', 4, 'Kurye & Saha', 'Courier & Field'],
            ['musteri-temsilcisi', 'icon-headset', 5, 'Müşteri Temsilcisi', 'Customer Agent'],
        ];

        $map = [];
        foreach ($defs as [$slug, $icon, $pos, $trName, $enName]) {
            $role = (new AuthorRole([
                ConfessionColumn::SLUG->value => $slug,
                ConfessionColumn::ICON_CLASS->value => $icon,
                ConfessionColumn::POSITION->value => $pos,
            ]))->save();

            $rid = $role->id() ?? 0;
            (new AuthorRoleTranslation([
                ConfessionColumn::ROLE_ID->value => $rid,
                ConfessionColumn::LOCALE->value => 'tr',
                ConfessionColumn::NAME->value => $trName,
            ]))->save();
            (new AuthorRoleTranslation([
                ConfessionColumn::ROLE_ID->value => $rid,
                ConfessionColumn::LOCALE->value => 'en',
                ConfessionColumn::NAME->value => $enName,
            ]))->save();
            $map[$slug] = $role;
        }

        return $map;
    }

    private function seedTags(): array
    {
        $defs = [
            ['iade-paketi', '#İadePaketi', 142],
            ['kampanya-gecesi', '#KampanyaGecesi', 118],
            ['buybox-savasi', '#BuyboxSavaşı', 96],
            ['desi-farki', '#DesiFarkı', 84],
            ['kargo-subesi', '#KargoŞubesi', 77],
            ['komisyon-faturasi', '#KomisyonFaturası', 65],
        ];

        $map = [];
        foreach ($defs as [$slug, $name, $count]) {
            $map[$slug] = (new Tag([
                ConfessionColumn::SLUG->value => $slug,
                ConfessionColumn::NAME->value => $name,
                ConfessionColumn::USAGE_COUNT->value => $count,
            ]))->save();
        }

        return $map;
    }
}
