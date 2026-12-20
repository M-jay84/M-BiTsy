<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Send a private message (new conversation or reply).
 *
 * Accepts username or numeric user ID as receiver.
 * When history is 0, sets history = new message id after insert.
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
    redirect('message/create', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Collect input
// ------------------------------------------------------------------
$senderId = (int) Auth::id();
$receiver = input_string('receiver');
$subject  = input_string('subject');
$body     = input_string('body');
$history  = input_int('history', 0);
$saveCopy = isset($_POST['save']);

if (strlen($body) < 5 || strlen($subject) < 3) {
    redirect('message/create', __('Small Input'), 'info');
}

// ------------------------------------------------------------------
// Resolve username → id when needed
// ------------------------------------------------------------------
if (!ctype_digit($receiver)) {
    $receiver = (int) DB::run(
        'SELECT id FROM users WHERE username = ?',
        [$receiver]
    )->fetchColumn();
} else {
    $receiver = (int) $receiver;
}

if ($receiver < 1) {
    redirect('message/create', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Insert message
// ------------------------------------------------------------------
$location = $saveCopy ? 'both' : 'in';

DB::run(
    'INSERT INTO messages (sender, receiver, added, subject, msg, unread, location, history)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    [
        $senderId,
        $receiver,
        date('Y-m-d H:i:s'),
        $subject,
        $body,
        'yes',
        $location,
        $history,
    ]
);

$newId = (int) DB::lastInsertId();

// Brand-new conversation: history points to itself
if ($history === 0) {
    DB::run(
        'UPDATE messages SET history = ? WHERE id = ?',
        [$newId, $newId]
    );
}

redirect('message/mailbox/outbox', __('Messages Sent'), 'success');