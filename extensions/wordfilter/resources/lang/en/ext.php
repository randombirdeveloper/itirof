<?php

declare(strict_types=1);

return [
    'ext.wordfilter.admin.nav_label' => 'Banned Words',
    'ext.wordfilter.admin.title' => 'Banned Word Filter',
    'ext.wordfilter.admin.subtitle' => 'Automatically block submissions containing banned words or phrases before publication.',
    'ext.wordfilter.admin.create_title' => 'Add Banned Words',
    'ext.wordfilter.admin.terms_label' => 'Words or Phrases (comma or newline separated)',
    'ext.wordfilter.admin.terms_placeholder' => 'spamword, illegalphrase',
    'ext.wordfilter.admin.match_mode' => 'Match Mode',
    'ext.wordfilter.admin.create_btn' => 'Add to Filter',
    'ext.wordfilter.admin.settings_title' => 'Filter Settings',
    'ext.wordfilter.admin.enabled' => 'Enable automatic word filter screening',
    'ext.wordfilter.admin.reveal_term' => 'Show matched banned word in user rejection message',
    'ext.wordfilter.admin.save_settings_btn' => 'Save Settings',
    'ext.wordfilter.admin.list_title' => 'Banned Word List',
    'ext.wordfilter.admin.hits_title' => 'Recent Blocked Attempts',
    'ext.wordfilter.admin.toggle_btn' => 'Toggle Status',
    'ext.wordfilter.admin.delete_btn' => 'Delete',
    'ext.wordfilter.admin.active' => 'Active',
    'ext.wordfilter.admin.inactive' => 'Inactive',
    'ext.wordfilter.mode.word' => 'Whole Word Match',
    'ext.wordfilter.mode.contains' => 'Substring Match',
    'ext.wordfilter.msg.created' => 'Banned words added successfully.',
    'ext.wordfilter.msg.updated' => 'Banned word status updated.',
    'ext.wordfilter.msg.deleted' => 'Banned word deleted.',
    'ext.wordfilter.msg.settings_saved' => 'Word filter settings saved.',
    'ext.wordfilter.error.rejected_generic' => 'Your submission was rejected because it contains a prohibited expression.',
    'ext.wordfilter.error.rejected_revealed' => 'Your submission was rejected because it contains a prohibited expression: :term',
];
