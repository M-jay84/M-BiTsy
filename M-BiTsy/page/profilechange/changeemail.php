<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Request an e-mail address change.
 *
 * Sends a confirmation link to the new address and stores
 * a temporary editsecret on the user row.
 *
 * Route: /profilechange/email/{userId}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\TTMail;

$currentUser = Auth::user();
$userId      = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if ($userId < 1) {
    redirect('home', __('Missing ID'), 'info');
}

if (!Auth::isStaff() && (int) $currentUser->id !== $userId) {
    redirect('profile/view/' . $userId, __('No Permission'), 'info');
}

if (!is_post()) {
    redirect('profile/view/' . $userId, __('Missing Form Data'), 'info');
}

csrf_verify() || redirect('profile/view/' . $userId, __('Invalid Request'), 'info');

// ------------------------------------------------------------------
// Validate new email + send confirmation
// ------------------------------------------------------------------
$email   = input_email('email', 'profile/view/' . $userId, false);
$sec     = mksecret();
$obemail = rawurlencode($email);

$username = (string) (
    $currentUser->username
    ?? DB::run('SELECT username FROM users WHERE id = ?', [$userId])->fetchColumn()
    ?: $userId
);

(new TTMail())->sendTemplate(
    $email,
    (CONFIG['SITENAME'] ?? '') . ' profile update confirmation',
    'changeemail',
    [
        'usersname'   => $username,
        'usersip'     => $_SERVER['REMOTE_ADDR'] ?? '',
        'usersid'     => (string) $userId,
        'userssecret' => $sec,
        'obemail'     => $obemail,
        'newemail'    => $email,
    ]
);

// Store secret so the confirmation link can be verified later
DB::run(
    'UPDATE users SET editsecret = ? WHERE id = ?',
    [$sec, $userId]
);

redirect('profile/view/' . $userId, __('Email Change Send'), 'success');