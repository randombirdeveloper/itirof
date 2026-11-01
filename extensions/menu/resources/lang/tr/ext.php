<?php

declare(strict_types=1);

return [
    'menu' => [
        'ui' => [
            'title' => 'Menü Yöneticisi',
            'heading' => 'Menüler',
            'slug_label' => 'Menü Kısa Adı',
            'create_button' => 'Menü Oluştur',
            'rename_button' => 'Menüyü Yeniden Adlandır',
            'delete_button' => 'Menüyü Sil',
            'add_item_button' => 'Menü Öğesi Ekle',
            'save_item_button' => 'Öğeyi Kaydet',
            'move_up' => 'Yukarı Taşı',
            'move_down' => 'Aşağı Taşı',
            'move_in' => 'Önceki Öğenin Altına Girintile',
            'move_out' => 'Üst Düzeye Çıkar',
            'target_type' => 'Hedef Türü',
            'target_value' => 'Hedef Değeri',
            'item_label' => 'Öğe Etiketi',
            'edit_button' => 'Menüyü Düzenle',
            'items_heading' => 'Menü Hiyerarşisi ve Öğeler',
            'empty' => 'Tanımlı menü öğesi yok.',
        ],
        'slugs' => [
            'primary' => 'Ana Üst Gezinme Menüsü',
            'header' => 'Üst Başlık Menüsü',
            'header-main' => 'Üst Gezinme Menüsü',
            'footer' => 'Alt Bilgi (Footer) Menüsü',
            'footer-sections' => 'Alt Bilgi Bölümler Menüsü',
            'footer-legal' => 'Alt Bilgi Hukuk ve KVKK Menüsü',
            'footer-contact' => 'Alt Bilgi İtiraz ve İletişim Menüsü',
            'sidebar' => 'Kenar Çubuğu Menüsü',
            'mobile' => 'Mobil Hızlı Menü',
        ],
        'error' => [
            'not_found' => 'İstenen menü veya menü öğesi bulunamadı.',
            'invalid_slug' => 'Menü kısa adı biçimi geçersiz.',
            'duplicate_slug' => ':slug kısa adına sahip bir menü zaten mevcut.',
            'cycle_detected' => 'Bu menü öğesini taşımak döngüsel bir hiyerarşi oluşturur.',
            'max_depth' => 'Menü hiyerarşisi en fazla :max derinliğini aşamaz.',
            'invalid_target' => 'Menü öğesi hedefi geçersiz veya izin verilmiyor.',
            'invalid_move' => 'İstenen menü öğesi taşıma işlemi gerçekleştirilemez.',
        ],
        'component' => [
            'menu' => 'Gezinme Menüsü',
            'prop_menu' => 'Menü',
            'prop_orientation' => 'Yönelim',
        ],
    ],
];
