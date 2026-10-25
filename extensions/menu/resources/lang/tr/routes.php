<?php

declare(strict_types=1);

return [
    'ext.menu.route.admin_index' => 'menuler',
    'ext.menu.route.admin_store' => 'menuler/olustur',
    'ext.menu.route.admin_edit' => 'menuler/{id}',
    'ext.menu.route.admin_rename' => 'menuler/{id}/yeniden-adlandir',
    'ext.menu.route.admin_delete' => 'menuler/{id}/sil',
    'ext.menu.route.admin_item_store' => 'menuler/{id}/ogeler',
    'ext.menu.route.admin_item_update' => 'menuler/{id}/ogeler/{item_id}/guncelle',
    'ext.menu.route.admin_item_move' => 'menuler/{id}/ogeler/{item_id}/tasi',
    'ext.menu.route.admin_item_delete' => 'menuler/{id}/ogeler/{item_id}/sil',
];
