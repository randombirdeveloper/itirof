<?php

declare(strict_types=1);

namespace Extensions\Confession\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Confession\Repositories\SettingRepository;

final class ConfessionDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private readonly SettingRepository $settings = new SettingRepository(),
        private readonly ConfessionTaxonomySeeder $taxonomySeeder = new ConfessionTaxonomySeeder(),
        private readonly ConfessionContentSeeder $contentSeeder = new ConfessionContentSeeder(),
        private readonly ConfessionFaqAndLegalSeeder $faqSeeder = new ConfessionFaqAndLegalSeeder(),
        private readonly ConfessionMenuAndLayoutSeeder $menuAndLayoutSeeder = new ConfessionMenuAndLayoutSeeder(),
    ) {}

    public function run(): void
    {
        if ($this->settings->count() === 0) {
            $taxonomies = $this->taxonomySeeder->seed();
            $this->contentSeeder->seed(
                is_array($taxonomies['categories'] ?? null) ? $taxonomies['categories'] : [],
                is_array($taxonomies['roles'] ?? null) ? $taxonomies['roles'] : [],
                is_array($taxonomies['tags'] ?? null) ? $taxonomies['tags'] : [],
            );
        } else {
            $this->taxonomySeeder->syncExistingIcons();
            $this->contentSeeder->syncExistingIcons();
        }

        $this->faqSeeder->seed();
        $this->menuAndLayoutSeeder->seed();
    }
}
