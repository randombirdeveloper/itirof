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
use Extensions\Confession\Enums\ConfessionIcon;
use Extensions\Confession\Repositories\AuthorRoleRepository;
use Extensions\Confession\Repositories\AuthorRoleTranslationRepository;
use Extensions\Confession\Repositories\CategoryRepository;
use Extensions\Confession\Repositories\CategoryTranslationRepository;
use Extensions\Confession\Repositories\SettingRepository;
use Extensions\Confession\Repositories\SettingTranslationRepository;
use Extensions\Confession\Repositories\TagRepository;

final class ConfessionTaxonomySeeder
{
    public function __construct(
        private readonly SettingRepository $settings = new SettingRepository(),
        private readonly SettingTranslationRepository $settingTranslations = new SettingTranslationRepository(),
        private readonly CategoryRepository $categories = new CategoryRepository(),
        private readonly CategoryTranslationRepository $categoryTranslations = new CategoryTranslationRepository(),
        private readonly AuthorRoleRepository $roles = new AuthorRoleRepository(),
        private readonly AuthorRoleTranslationRepository $roleTranslations = new AuthorRoleTranslationRepository(),
        private readonly TagRepository $tags = new TagRepository(),
    ) {}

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
            ['branding', 'site.brand_name', 'itirof', 'itirof'],
            ['branding', 'site.brand_subtitle', 'Kampüs İtiraf & Günlük Panosu', 'Campus Confession & Daily Board'],
            ['branding', 'site.footer_about', 'Kampüs anılarının, ders aralarının ve nöbet hikayelerinin anonim olarak paylaşıldığı öğrenci panosu.', 'Student board where campus memories, lecture breaks, and night-shift stories are shared anonymously.'],
            ['branding', 'site.copyright', '© 2026 itirof', '© 2026 itirof'],
            ['metrics', 'hero.stat_confessions', '642+', '642+'],
            ['metrics', 'hero.stat_anonymity', '%100', '100%'],
            ['metrics', 'hero.stat_active_readers', '2.4K', '2.4K'],
        ];

        foreach ($rows as [$group, $key, $trVal, $enVal]) {
            $setting = $this->settings->save(new Setting([
                ConfessionColumn::GROUP_KEY->value => $group,
                ConfessionColumn::KEY_NAME->value => $key,
                ConfessionColumn::VALUE_TYPE->value => 'string',
                ConfessionColumn::IS_TRANSLATABLE->value => 1,
            ]));

            $sid = $setting->id() ?? 0;
            $this->settingTranslations->save(new SettingTranslation([
                ConfessionColumn::SETTING_ID->value => $sid,
                ConfessionColumn::LOCALE->value => 'tr',
                ConfessionColumn::VALUE_TEXT->value => $trVal,
            ]));
            $this->settingTranslations->save(new SettingTranslation([
                ConfessionColumn::SETTING_ID->value => $sid,
                ConfessionColumn::LOCALE->value => 'en',
                ConfessionColumn::VALUE_TEXT->value => $enVal,
            ]));
        }
    }

    private function seedCategories(): array
    {
        $defs = [
            ['ask-iliskiler', ConfessionIcon::HEART->value, 'coral', 1, 'Aşk & İlişkiler', 'Love & Relationships', 'Aşk & Kampüs Romantizmi', 'Love & Campus Romance'],
            ['kayip-esya', ConfessionIcon::KEY->value, 'amber', 2, 'Kayıp Eşya', 'Lost & Found', 'Kayıp Eşya & Bulunanlar', 'Lost & Found Items'],
            ['tip-hastane', ConfessionIcon::STETHOSCOPE->value, 'plum', 3, 'Tıp & Hastane', 'Clinic & Hospital', 'Tıp & Hastane Nöbeti', 'Clinic & Hospital Shifts'],
            ['kutuphane-ders', ConfessionIcon::BOOK_OPEN->value, 'sage', 4, 'Kütüphane & Ders', 'Library & Exams', 'Kütüphane & Komite / Sınav', 'Library & Committee Exams'],
            ['kampus-yurt', ConfessionIcon::MUG_HOT->value, 'sky', 5, 'Kampüs & Yurt', 'Campus & Dorm', 'Kampüs, Yurt & Ev Arkadaşı', 'Campus, Dorm & Roommates'],
        ];

        $map = [];
        foreach ($defs as [$slug, $icon, $accent, $pos, $trName, $enName, $trDesc, $enDesc]) {
            $cat = $this->categories->save(new Category([
                ConfessionColumn::SLUG->value => $slug,
                ConfessionColumn::ICON_CLASS->value => $icon,
                ConfessionColumn::ACCENT_VARIANT->value => $accent,
                ConfessionColumn::POSITION->value => $pos,
                ConfessionColumn::IS_ACTIVE->value => 1,
            ]));

            $cid = $cat->id() ?? 0;
            $this->categoryTranslations->save(new CategoryTranslation([
                ConfessionColumn::CATEGORY_ID->value => $cid,
                ConfessionColumn::LOCALE->value => 'tr',
                ConfessionColumn::NAME->value => $trName,
                ConfessionColumn::DESCRIPTION->value => $trDesc,
            ]));
            $this->categoryTranslations->save(new CategoryTranslation([
                ConfessionColumn::CATEGORY_ID->value => $cid,
                ConfessionColumn::LOCALE->value => 'en',
                ConfessionColumn::NAME->value => $enName,
                ConfessionColumn::DESCRIPTION->value => $enDesc,
            ]));
            $map[$slug] = $cat;
        }

        return $map;
    }

    private function seedAuthorRoles(): array
    {
        $defs = [
            ['donem-3-tip', ConfessionIcon::STETHOSCOPE->value, 1, 'dönem 3 • tıp', 'Year 3 • Med'],
            ['donem-4-stajyer', ConfessionIcon::USER_GRADUATE->value, 2, 'dönem 4 stajyer', 'Year 4 Clerk'],
            ['intorn', ConfessionIcon::STETHOSCOPE->value, 3, 'intörn', 'Intern'],
            ['donem-2', ConfessionIcon::BOOK_OPEN->value, 4, 'dönem 2', 'Year 2'],
            ['donem-1', ConfessionIcon::GRADUATION_CAP->value, 5, 'dönem 1', 'Year 1'],
        ];

        $map = [];
        foreach ($defs as [$slug, $icon, $pos, $trName, $enName]) {
            $role = $this->roles->save(new AuthorRole([
                ConfessionColumn::SLUG->value => $slug,
                ConfessionColumn::ICON_CLASS->value => $icon,
                ConfessionColumn::POSITION->value => $pos,
            ]));

            $rid = $role->id() ?? 0;
            $this->roleTranslations->save(new AuthorRoleTranslation([
                ConfessionColumn::ROLE_ID->value => $rid,
                ConfessionColumn::LOCALE->value => 'tr',
                ConfessionColumn::NAME->value => $trName,
            ]));
            $this->roleTranslations->save(new AuthorRoleTranslation([
                ConfessionColumn::ROLE_ID->value => $rid,
                ConfessionColumn::LOCALE->value => 'en',
                ConfessionColumn::NAME->value => $enName,
            ]));
            $map[$slug] = $role;
        }

        return $map;
    }

    public function syncExistingIcons(): void
    {
        $categoryIcons = [
            'ask-iliskiler' => ConfessionIcon::HEART->value,
            'kayip-esya' => ConfessionIcon::KEY->value,
            'tip-hastane' => ConfessionIcon::STETHOSCOPE->value,
            'kutuphane-ders' => ConfessionIcon::BOOK_OPEN->value,
            'kampus-yurt' => ConfessionIcon::MUG_HOT->value,
        ];
        foreach ($categoryIcons as $slug => $icon) {
            $category = $this->categories->findBySlug($slug);
            if ($category !== null && $category->iconClass() !== $icon) {
                $this->categories->save($category->set(ConfessionColumn::ICON_CLASS, $icon));
            }
        }

        $roleIcons = [
            'donem-3-tip' => ConfessionIcon::STETHOSCOPE->value,
            'donem-4-stajyer' => ConfessionIcon::USER_GRADUATE->value,
            'intorn' => ConfessionIcon::STETHOSCOPE->value,
            'donem-2' => ConfessionIcon::BOOK_OPEN->value,
            'donem-1' => ConfessionIcon::GRADUATION_CAP->value,
        ];
        foreach ($roleIcons as $slug => $icon) {
            $role = $this->roles->findBySlug($slug);
            if ($role !== null && $role->iconClass() !== $icon) {
                $this->roles->save($role->set(ConfessionColumn::ICON_CLASS, $icon));
            }
        }

        foreach (['site.brand_name' => 'itirof', 'site.copyright' => '© 2026 itirof'] as $key => $val) {
            $setting = $this->settings->findByKeyName($key);
            if ($setting !== null && $setting->id() !== null) {
                $this->settingTranslations->upsertTranslation($setting->id(), 'tr', $val);
                $this->settingTranslations->upsertTranslation($setting->id(), 'en', $val);
            }
        }
    }

    private function seedTags(): array
    {
        $defs = [
            ['poliklinik', '#poliklinik', 148],
            ['merkezkutuphane', '#merkezkütüphane', 112],
            ['kampusmetro', '#kampüsmetro', 94],
            ['gecenobeti', '#gecenöbeti', 91],
            ['amfi2', '#amfi2', 83],
            ['yemekhane', '#yemekhane', 64],
            ['kayipesya', '#kayıpeşya', 57],
            ['amfi1', '#amfi1', 52],
        ];

        $map = [];
        foreach ($defs as [$slug, $name, $count]) {
            $map[$slug] = $this->tags->save(new Tag([
                ConfessionColumn::SLUG->value => $slug,
                ConfessionColumn::NAME->value => $name,
                ConfessionColumn::USAGE_COUNT->value => $count,
            ]));
        }

        return $map;
    }
}
