<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a comment (staff only).
 *
 * Route: /comment/delete/{commentId}/{itemId}/{type}
 *
 * Decrements the torrent comment counter when applicable.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

if (!Auth::check() || !Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Route params
// ------------------------------------------------------------------
$commentId = (int) router_param(0, 0);
$itemId    = (int) router_param(1, 0);
$type      = (string) router_param(2, '');

if ($commentId < 1) {
    redirect('home', __('Missing ID'), 'info');
}

$userId = (int) Auth::id();

// ------------------------------------------------------------------
// Keep torrent comment counter in sync
// ------------------------------------------------------------------
if ($type === 'torrent') {
    $row = DB::run(
        'SELECT torrent FROM comments WHERE id = ?',
        [$commentId]
    )->fetch(PDO::FETCH_ASSOC);

    $torrentId = (int) ($row['torrent'] ?? 0);

    if ($torrentId > 0) {
        DB::run(
            'UPDATE torrents
             SET comments = GREATEST(comments - 1, 0)
             WHERE id = ?',
            [$torrentId]
        );
    }
}

// ------------------------------------------------------------------
// Delete the comment and log the action
// ------------------------------------------------------------------
DB::run('DELETE FROM comments WHERE id = ?', [$commentId]);

LogsHelper::write('User ' . $userId . ' deleted comment ID: ' . $commentId);

redirect("comment/view/{$itemId}/{$type}", __('Delete Complete'), 'success');