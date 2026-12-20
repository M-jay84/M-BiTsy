<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update a comment.
 *
 * Route: /comment/submit/{targetId}/{type}
 * Allowed types: torrent | news
 *
 * If comment_id is provided → update existing comment.
 * Otherwise → insert a new comment.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Route params + request validation
// ------------------------------------------------------------------
$targetId = (int) router_param(0, 0);
$type     = (string) router_param(1, 'torrent');

if ($targetId < 1) {
    redirect('home', __('Missing ID'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect("comment/view/{$targetId}/{$type}", __('Invalid Request'), 'info');
}

$userId    = (int) Auth::id();
$commentId = input_int('comment_id', 0);
$text      = input_string('text');

if ($text === '') {
    redirect("comment/view/{$targetId}/{$type}", __('Missing Form Data'), 'info');
}

$allowed = ['torrent', 'req', 'news'];

if (!in_array($type, $allowed, true)) {
    redirect('home', __('Action Failed'), 'info');
}

// ------------------------------------------------------------------
// New comment
// ------------------------------------------------------------------
if ($commentId < 1) {
    // Keep torrent comment counter in sync
    if ($type === 'torrent') {
        DB::run(
            'UPDATE torrents SET comments = comments + 1 WHERE id = ?',
            [$targetId]
        );
    }

    // Column name is restricted to the whitelist above
    $sql = "INSERT INTO comments (user, `{$type}`, added, text, type)
            VALUES (?, ?, ?, ?, ?)";

    $ok = DB::run($sql, [$userId, $targetId, date('Y-m-d H:i:s'), $text, $type]);

    if ($ok) {
        redirect("comment/view/{$targetId}/{$type}", __('Success'), 'success');
    }

    redirect("comment/view/{$targetId}/{$type}", __('Action Failed'), 'info');
}

// ------------------------------------------------------------------
// Edit existing comment
// ------------------------------------------------------------------
DB::run(
    'UPDATE comments SET text = ? WHERE id = ?',
    [$text, $commentId]
);

LogsHelper::write('User ' . $userId . ' edited comment ID: ' . $commentId);

redirect("comment/view/{$targetId}/{$type}", __('Update Complete'), 'success');