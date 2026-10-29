<?php

declare(strict_types=1);

namespace Extensions\Seo\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Seo\Enums\SeoSettingKey;
use Extensions\Seo\Repositories\SeoSettingRepository;

final readonly class SeoDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private SeoSettingRepository $settings = new SeoSettingRepository(),
    ) {}

    public function run(): void
    {
        $defaults = [
            SeoSettingKey::TITLE_TEMPLATE->value => '%title% - %site_name%',
            SeoSettingKey::DEFAULT_DESCRIPTION->value => 'Campus confession and community platform.',
            SeoSettingKey::DEFAULT_KEYWORDS->value => 'campus, confession, community, anonymous',
            SeoSettingKey::ROBOTS_TXT->value => "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /yonetim",
            SeoSettingKey::SITEMAP_ENABLED->value => '1',
            SeoSettingKey::SITEMAP_CACHE_TTL->value => '3600',
        ];

        $map = $this->settings->getMap();
        foreach ($defaults as $key => $val) {
            if (!isset($map[$key])) {
                $this->settings->upsert($key, $val);
            }
        }
    }
}
