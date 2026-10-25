<?php

declare(strict_types=1);

return [
    'pagebuilder' => [
        'ui' => [
            'title' => 'Sayfa Oluşturucu Yerleşimleri',
            'create_slot' => 'Yerleşim Alanı Oluştur',
            'slot' => 'Alan Adı',
            'editor' => 'Yerleşim Düzenleyici',
            'palette' => 'Bileşen Paleti',
            'add_node' => 'Bileşen Ekle',
            'update_props' => 'Özellikleri Güncelle',
            'move_node' => 'Bileşeni Taşı',
            'delete_node' => 'Bileşeni Sil',
            'save_draft' => 'Taslağı Kaydet',
            'publish' => 'Yerleşimi Yayınla',
            'rollback' => 'Sürüme Geri Dön',
            'versions' => 'Sürüm Geçmişi',
            'preview' => 'Taslağı Önizle',
            'note' => 'Sürüm Notu',
            'missing_components_banner' => 'Bu yerleşimdeki bazı bileşenler etkin tema tarafından sağlanmıyor ve gösterimde atlanacak.',
            'dnd_moved' => 'Bileşen taşındı.',
            'dnd_rejected' => 'Taşıma reddedildi; önceki sıra geri yüklendi.',
            'log_missing_component' => 'Eksik sayfa oluşturucu bileşeni gösterimde atlandı.',
        ],
        'error' => [
            'not_found' => 'İstenen yerleşim bulunamadı.',
            'invalid_slot' => 'Geçersiz alan adı.',
            'slot_taken' => 'Bu alan için zaten bir yerleşim mevcut.',
            'tree_too_large' => 'Yerleşim ağacı 512 KB boyut sınırını aşıyor.',
            'too_many_nodes' => 'Yerleşim ağacı 300 düğüm sınırını aşıyor.',
            'max_depth' => 'Yerleşim ağacı maksimum 8 derinlik sınırını aşıyor.',
            'invalid_node' => 'Geçersiz yerleşim düğümü biçimi.',
            'duplicate_node_id' => 'Yerleşim ağacında yinelenen düğüm kimliği.',
            'unknown_component' => 'Yerleşim ağacında bilinmeyen bileşen türü.',
            'child_not_accepted' => 'Üst bileşen bu alt bileşen türünü kabul etmiyor.',
            'invalid_prop' => 'Geçersiz bileşen özellik değeri.',
            'cycle' => 'Bir bileşen kendi alt öğesinin içine taşınamaz.',
            'version_not_found' => 'İstenen yerleşim sürümü bulunamadı.',
        ],
        'component' => [
            'container_label' => 'Kapsayıcı',
            'row_label' => 'Satır',
            'column_label' => 'Sütun',
            'section_label' => 'Bölüm',
            'prop_width' => 'Kapsayıcı Genişliği',
            'prop_gap' => 'Izgara Boşluğu',
            'prop_span' => 'Sütun Genişliği',
            'prop_tag' => 'HTML Etiketi',
        ],
    ],
];
