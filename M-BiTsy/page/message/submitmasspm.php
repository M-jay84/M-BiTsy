<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Send a mass private message to selected user classes (class > 6).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Access checks (class > 6)
// ------------------------------------------------------------------
if (!Auth::check() || (int) ($currentUser->class ?? 0) <= 6) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post()) {
    redirect('message/admin', __('Invalid Request'), 'info');
}

csrf_verify() || redirect('message/admin', __('Invalid Request'), 'info');

// ------------------------------------------------------------------
// Collect input
// ------------------------------------------------------------------
$msg     = input_string('msg');
$subject = input_string('subject');
$sender  = (input_string('sender') === 'system') ? 0 : (int) $currentUser->id;

if ($msg === '') {
    redirect('message/admin', __('Missing Form Data'), 'info');
}

$classes = input_multi_ids('classes');

if ($classes === '') {
    redirect('message/admin', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Send to every user in the selected classes
// ------------------------------------------------------------------
$users = DB::run(
    "SELECT id FROM users WHERE class IN ($classes)"
)->fetchAll(PDO::FETCH_COLUMN);

foreach ($users as $uid) {
    DB::run(
        'INSERT INTO messages (sender, receiver, added, msg, subject, unread, location)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$sender, (int) $uid, date('Y-m-d H:i:s'), $msg, $subject, 'yes', 'in']
    );
}

LogsHelper::write('Mass PM by user id ' . $currentUser->id);

redirect('message/admin', __('Success'), 'success');