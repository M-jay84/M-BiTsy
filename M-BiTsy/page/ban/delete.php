<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Deletes one or more selected bans.
 *
 * Expects a POST with CSRF token and an array of ban IDs.
 * Each deleted ban is logged.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('ban/admin', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Selected IDs
// ------------------------------------------------------------------
$idList = input_multi_ids('ids');

if ($idList === '') {
    redirect('ban/admin', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Fetch the bans that will be deleted (for logging)
// ------------------------------------------------------------------
$bans = DB::run(
    "SELECT id, first, last, type
     FROM bans
     WHERE id IN ($idList)"
)->fetchAll(PDO::FETCH_ASSOC);

if ($bans === []) {
    redirect('ban/admin', __('Nothing Selected'), 'info');
}

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Delete + log each ban
// ------------------------------------------------------------------
foreach ($bans as $row) {
    DB::run(
        'DELETE FROM bans WHERE id = ?',
        [(int) $row['id']]
    );

    LogsHelper::write(sprintf(
        'Ban (%s - %s, type: %s) was removed by %s (%s)',
        $row['first'] ?? '',
        $row['last'] ?? '',
        $row['type'] ?? '',
        (string) ($currentUser->id ?? 0),
        (string) ($currentUser->username ?? '')
    ));
}

redirect(
    'ban/admin',
    __('Action Complete'),
    'success'
);