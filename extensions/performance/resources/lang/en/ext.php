<?php

declare(strict_types=1);

return [
    'admin' => [
        'title' => 'Performance & Web Vitals',
        'nav_label' => 'Performance',
        'cache_section_title' => 'Full-Page Cache & Status',
        'cache_hits' => 'Cache Hits',
        'cache_misses' => 'Cache Misses',
        'cache_hit_ratio' => 'Cache Hit Ratio',
        'purge_help' => 'Purging the full-page cache increments the active cache version and forces all anonymous pages to re-render fresh content.',
        'purge_btn' => 'Purge Entire Page Cache',
        'settings_section_title' => 'Performance Settings',
        'page_cache_enabled' => 'Enable Anonymous Full-Page Cache',
        'page_cache_ttl' => 'Cache TTL in Seconds (Default: 3600)',
        'speculation_rules_enabled' => 'Enable Speculation Rules API (Chromium Prerendering)',
        'speculation_mode' => 'Speculation Mode',
        'mode_moderate' => 'Moderate (Hover / Pointer Down)',
        'mode_eager' => 'Eager (Immediate Viewport)',
        'mode_conservative' => 'Conservative (Click Intent)',
        'web_vitals_enabled' => 'Enable Core Web Vitals RUM Beaconing',
        'save_settings_btn' => 'Save Performance Settings',
        'rum_section_title' => 'Real User Monitoring (RUM) — Core Web Vitals (p75 Score)',
        'beacons_section_title' => 'Recent Telemetry Beacons',
        'col_metric' => 'Metric',
        'col_p75' => 'p75 Value',
        'col_good' => 'Good Samples',
        'col_needs_improvement' => 'Needs Improvement',
        'col_poor' => 'Poor Samples',
        'col_total' => 'Total Samples',
        'col_value' => 'Value',
        'col_rating' => 'Rating',
        'col_path' => 'Path',
        'col_device' => 'Device',
        'cache_purged' => 'Page cache was purged successfully.',
        'settings_saved' => 'Performance settings saved successfully.',
    ],
    'api' => [
        'metric_saved' => 'Metric recorded successfully.',
    ],
];
