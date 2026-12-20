<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update a permission set (staff only).
 *
 * permission_id < 1 → INSERT
 * permission_id >= 1 → UPDATE
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('group/view', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Collect input
// ------------------------------------------------------------------
$permissionId   = input_int('permission_id', 0);
$permissionName = input_string('permission_name');

$fields = [
    'view_torrents', 'edit_torrents', 'delete_torrents',
    'view_users', 'edit_users', 'delete_users',
    'view_news', 'edit_news', 'delete_news',
    'view_forum', 'edit_forum', 'delete_forum',
    'can_upload', 'can_download', 'control_panel',
];

$perms = [];

foreach ($fields as $f) {
    $perms[$f] = input_string($f, 'no') === 'yes' ? 'yes' : 'no';
}

if ($permissionName === '') {
    redirect('group/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Insert or update
// ------------------------------------------------------------------
if ($permissionId < 1) {
    $cols         = implode(', ', $fields);
    $placeholders = implode(', ', array_fill(0, count($fields), '?'));

    DB::run(
        "INSERT INTO permissions (permission_name, $cols)
         VALUES (?, $placeholders)",
        array_merge([$permissionName], array_values($perms))
    );
} else {
    $set    = [];
    $params = [];

    foreach ($perms as $col => $val) {
        $set[]    = "$col = ?";
        $params[] = $val;
    }

    $params[] = $permissionName;
    $params[] = $permissionId;

    DB::run(
        'UPDATE permissions SET ' . implode(', ', $set) . ', permission_name = ?
         WHERE permission_id = ?',
        $params
    );
}

redirect('group/view', __('Success'), 'success');