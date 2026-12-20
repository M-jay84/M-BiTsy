<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Edit a shoutbox message.
 *
 * Staff/mods can edit any; authors can edit their own.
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

$user    = Auth::user();
$ownerId = input_int('user', 0);
$msgId   = input_int('id', 0);
$message = trim(input_string('text'));

// ------------------------------------------------------------------
// Permission: staff or original author
// ------------------------------------------------------------------
$isStaff = Auth::isStaff() || (($user->edit_users ?? '') === 'yes');

if (!$isStaff && (int) $user->id !== $ownerId) {
    redirect('home', __('No Permission'), 'info');
}

if ($msgId < 1 || $message === '') {
    redirect('home', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Update
// ------------------------------------------------------------------
DB::run(
    'UPDATE shoutbox SET message = ? WHERE msgid = ?',
    [$message, $msgId]
);

redirect('home', __('Update Complete'), 'success');