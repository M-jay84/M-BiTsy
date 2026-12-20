<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bookmark actions.
 *
 * 1. Bulk delete (POST mode=delete + ids[])
 * 2. Toggle single torrent bookmark (GET /bookmark/action/{torrentId})
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$currentUser = Auth::user();
$uid         = (int) $currentUser->id;

// ------------------------------------------------------------------
// Bulk delete from bookmark list
// ------------------------------------------------------------------
if (is_post()) {
    csrf_verify() || redirect('bookmark/view/' . $uid, __('Invalid Request'), 'info');

    $mode = input_string('mode', '');

    if ($mode === 'delete') {
        $ids = (string) input_multi_ids('ids');

        if ($ids === '') {
            redirect('bookmark/view/' . $uid, __('Nothing Selected'), 'info');
        }

        DB::run(
            "DELETE FROM bookmarks
             WHERE userid = ?
               AND type = 'torrent'
               AND id IN ($ids)", [$uid]
        );

        redirect('bookmark/view/' . $uid, __('Delete Complete'), 'success');
    }
}

// ------------------------------------------------------------------
// Toggle single torrent bookmark
// ------------------------------------------------------------------
$torrentId = (int) router_param(0, 0);

if ($torrentId < 1) {
    redirect('home', __('Missing ID'), 'info');
}

$exists = (int) DB::run(
    "SELECT COUNT(*) FROM bookmarks
     WHERE userid = ? AND targetid = ? AND type = 'torrent'",
    [$uid, $torrentId]
)->fetchColumn();

// Already bookmarked → remove
if ($exists > 0) {
    DB::run(
        "DELETE FROM bookmarks
         WHERE userid = ? AND targetid = ? AND type = 'torrent'",
        [$uid, $torrentId]
    );

    redirect('torrent/view/' . $torrentId, __('Delete Complete'), 'success');
}

// Ensure torrent exists before inserting
$torrentExists = (int) DB::run(
    'SELECT COUNT(*) FROM torrents WHERE id = ?',
    [$torrentId]
)->fetchColumn();

if ($torrentExists < 1) {
    redirect('home', __('Torrent Not Found'), 'info');
}

DB::run(
    'INSERT INTO bookmarks (userid, targetid, type) VALUES (?, ?, ?)',
    [$uid, $torrentId, 'torrent']
);

redirect('torrent/view/' . $torrentId, __('Item Bookmarked'), 'success');