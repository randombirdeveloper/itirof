<?php

declare(strict_types=1);

return [
    'admin' => [
        'title' => 'Performans ve Web Vitals',
        'nav_label' => 'Performans',
        'cache_section_title' => 'Tam Sayfa Önbellek ve Durum',
        'cache_hits' => 'Önbellek İsabeti',
        'cache_misses' => 'Önbellek Iskası',
        'cache_hit_ratio' => 'Önbellek İsabet Oranı',
        'purge_help' => 'Tam sayfa önbelleğini temizlemek aktif önbellek sürümünü artırır ve tüm anonim sayfaların yeniden oluşturulmasını sağlar.',
        'purge_btn' => 'Tüm Sayfa Önbelleğini Temizle',
        'settings_section_title' => 'Performans Ayarları',
        'page_cache_enabled' => 'Anonim Tam Sayfa Önbelleğini Etkinleştir',
        'page_cache_ttl' => 'Önbellek Süresi Saniye (Varsayılan: 3600)',
        'speculation_rules_enabled' => 'Speculation Rules API (Chromium Ön Yükleme) Etkinleştir',
        'speculation_mode' => 'Ön Yükleme Modu',
        'mode_moderate' => 'Dengeli (Üzerine Gelince)',
        'mode_eager' => 'Hızlı (Anında Ön Yükleme)',
        'mode_conservative' => 'Temkinli (Tıklama Anında)',
        'web_vitals_enabled' => 'Core Web Vitals RUM Telemetrisini Etkinleştir',
        'save_settings_btn' => 'Performans Ayarlarını Kaydet',
        'rum_section_title' => 'Gerçek Kullanıcı İzleme (RUM) — Core Web Vitals (p75 Skoru)',
        'beacons_section_title' => 'Son Telemetri Kayıtları',
        'col_metric' => 'Metrik',
        'col_p75' => 'p75 Değeri',
        'col_good' => 'İyi Örnekler',
        'col_needs_improvement' => 'Geliştirilmeli',
        'col_poor' => 'Zayıf Örnekler',
        'col_total' => 'Toplam Örnek',
        'col_value' => 'Değer',
        'col_rating' => 'Derece',
        'col_path' => 'Yol',
        'col_device' => 'Cihaz',
        'cache_purged' => 'Sayfa önbelleği başarıyla temizlendi.',
        'settings_saved' => 'Performans ayarları başarıyla kaydedildi.',
    ],
    'api' => [
        'metric_saved' => 'Metrik başarıyla kaydedildi.',
    ],
];
