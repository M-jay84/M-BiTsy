<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete selected torrent requests.
 *
 * Staff may delete any; users only their own.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('request/view', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Collect IDs
// ------------------------------------------------------------------
$raw    = input_multi_ids('ids');

if ($raw === '') {
    redirect('request/view', __('Nothing Selected'), 'info');
}

$uid   = Auth::id();
$staff = Auth::isStaff();

// ------------------------------------------------------------------
// Delete each selected request (and its votes)
// ------------------------------------------------------------------
foreach ([$raw] as $rid) {
    if ($staff) {
        DB::run('DELETE FROM requests WHERE id = ?', [$rid]);
        DB::run('DELETE FROM addedrequests WHERE requestid = ?', [$rid]);
        continue;
    }

    // Non-staff: only own requests
    $own = (int) DB::run(
        'SELECT COUNT(*) FROM requests WHERE id = ? AND userid = ?',
        [$rid, $uid]
    )->fetchColumn();

    if ($own > 0) {
        DB::run('DELETE FROM requests WHERE id = ? AND userid = ?', [$rid, $uid]);
        DB::run('DELETE FROM addedrequests WHERE requestid = ?', [$rid]);
    }
}

redirect('request/view', __('Delete Complete'), 'success');