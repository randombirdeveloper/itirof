<?php

declare(strict_types=1);

return [
    'ext.pagebuilder.route.admin_index' => 'sayfa-olusturucu',
    'ext.pagebuilder.route.admin_store' => 'sayfa-olusturucu/olustur',
    'ext.pagebuilder.route.admin_editor' => 'sayfa-olusturucu/{id}',
    'ext.pagebuilder.route.admin_node_add' => 'sayfa-olusturucu/{id}/dugumler',
    'ext.pagebuilder.route.admin_node_update' => 'sayfa-olusturucu/{id}/dugumler/{nodeId}/guncelle',
    'ext.pagebuilder.route.admin_node_move' => 'sayfa-olusturucu/{id}/dugumler/tasi',
    'ext.pagebuilder.route.admin_node_delete' => 'sayfa-olusturucu/{id}/dugumler/{nodeId}/sil',
    'ext.pagebuilder.route.admin_draft_save' => 'sayfa-olusturucu/{id}/taslak',
    'ext.pagebuilder.route.admin_publish' => 'sayfa-olusturucu/{id}/yayinla',
    'ext.pagebuilder.route.admin_rollback' => 'sayfa-olusturucu/{id}/geri-al',
    'ext.pagebuilder.route.admin_versions' => 'sayfa-olusturucu/{id}/surumler',
    'ext.pagebuilder.route.admin_preview' => 'sayfa-olusturucu/{id}/onizleme',
];
