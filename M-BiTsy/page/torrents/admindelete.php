<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bulk-delete selected torrents (staff only).
 *
 * Removes related peers, comments, ratings, files, images, NFO,
 * reports, snatches, likes, and tags.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('torrents/admin', __('Nothing Selected'), 'info');
}

$ids = input_multi_ids('ids');

if ($ids === '') {
    redirect('torrents/admin', __('Nothing Selected'), 'info');
}

$currentUserId = (int) Auth::id();

// ------------------------------------------------------------------
// Process each selected torrent
// ------------------------------------------------------------------
foreach ([$ids] as $rawId) {
    $id = (int) $rawId;

    if ($id < 1) {
        continue;
    }

    // Load image filenames so we can delete the physical files
    $row = DB::run(
        'SELECT image1, image2 FROM torrents WHERE id = ?',
        [$id]
    )->fetch(PDO::FETCH_ASSOC) ?: [];

    // Related database rows
    foreach (['peers', 'comments', 'ratings', 'files'] as $table) {
        DB::run("DELETE FROM `$table` WHERE torrent = ?", [$id]);
    }

    // Physical .torrent file
    if (is_file(TORRENT_PATH . "/{$id}.torrent")) {
        @unlink(TORRENT_PATH . "/{$id}.torrent");
    }

    // Images
    if (!empty($row['image1'])) {
        @unlink(IMAGE_PATH . '/' . $row['image1']);
    }

    if (!empty($row['image2'])) {
        @unlink(IMAGE_PATH . '/' . $row['image2']);
    }

    // NFO
    @unlink(NFOS_PATH . "/{$id}.nfo");

    // Main row + remaining relations
    DB::run('DELETE FROM torrents WHERE id = ?', [$id]);
    DB::run('DELETE FROM reports WHERE votedfor = ? AND type = ?', [$id, 'torrent']);
    DB::run('DELETE FROM snatched WHERE tid = ?', [$id]);
    DB::run('DELETE FROM likes WHERE liked = ? AND type = ?', [$id, 'torrent']);
    DB::run('DELETE FROM torrenttag WHERE torrentid = ?', [$id]);

    LogsHelper::write("Torrent ID {$id} deleted by {$currentUserId}");
}

redirect('torrents/admin', __('Delete Complete'), 'success');