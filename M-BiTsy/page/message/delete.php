<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete or mark-read selected mailbox messages.
 *
 * Route: /message/delete/{inbox|outbox}
 *
 * Soft-delete for "both" location messages; hard-delete for single-location.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$type = (string) router_param(0, 'inbox');

if (!in_array($type, ['inbox', 'outbox'], true)) {
    $type = 'inbox';
}

if (!is_post() || !csrf_verify()) {
    redirect('message/mailbox/' . $type, __('Nothing Found'), 'info');
}

$userid = (int) Auth::id();
$idList = input_multi_ids('del');

if ($idList === '') {
    redirect('message/mailbox/' . $type, __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Mark as read (inbox only)
// ------------------------------------------------------------------
if (!empty($_POST['read'])) {
    DB::run(
        "UPDATE messages SET unread = 'no'
         WHERE id IN ($idList) AND receiver = ?",
        [$userid]
    );

    redirect('message/mailbox/' . $type, __('Success'), 'success');
}

// ------------------------------------------------------------------
// Delete / soft-move
// ------------------------------------------------------------------
if ($type === 'inbox') {
    // Messages stored as "both" → move to outbox side only
    DB::run(
        "UPDATE messages SET location = 'out'
         WHERE location = 'both' AND receiver = ? AND id IN ($idList)",
        [$userid]
    );

    // Messages stored as inbox-only → hard delete
    DB::run(
        "DELETE FROM messages
         WHERE location = 'in' AND receiver = ? AND id IN ($idList)",
        [$userid]
    );
} else {
    // Messages stored as "both" → move to inbox side only
    DB::run(
        "UPDATE messages SET location = 'in'
         WHERE location = 'both' AND sender = ? AND id IN ($idList)",
        [$userid]
    );

    // Outbox / draft / template → hard delete
    DB::run(
        "DELETE FROM messages
         WHERE location IN ('out','draft','template')
           AND sender = ?
           AND id IN ($idList)",
        [$userid]
    );
}

redirect('message/mailbox/' . $type, __('Success'), 'success');