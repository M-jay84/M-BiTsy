<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Post a new shoutbox message.
 *
 * Blocks banned users and ignores duplicate messages within 30 seconds.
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
    redirect('home', __('Nothing Found'), 'info');
}

$user = Auth::user();

// Banned from shoutbox?
if (($user->shoutboxpos ?? '') === 'yes' || empty($user->id)) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Validate message
// ------------------------------------------------------------------
$message = trim(input_string('message'));

if ($message === '') {
    redirect('home', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Prevent spam: same message within 30 seconds
// ------------------------------------------------------------------
$dup = (int) DB::run(
    'SELECT COUNT(*) FROM shoutbox
     WHERE message = ? AND user = ?
       AND UNIX_TIMESTAMP(?) - UNIX_TIMESTAMP(date) < 30',
    [$message, $user->username, date('Y-m-d H:i:s')]
)->fetchColumn();

if ($dup === 0) {
    DB::run(
        'INSERT INTO shoutbox (userid, date, user, message) VALUES (?, ?, ?, ?)',
        [(int) $user->id, date('Y-m-d H:i:s'), $user->username, $message]
    );
}

redirect('home', __('Success'), 'success');