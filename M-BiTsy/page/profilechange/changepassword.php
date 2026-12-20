<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Change a user’s password.
 *
 * Route: /profilechange/password/{userId}
 *
 * Owner or staff only. Logs the user out after a successful change.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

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
// Validate passwords
// ------------------------------------------------------------------
$chpassword = input_string('chpassword');
$passagain  = input_string('passagain');

if ($chpassword === '' || $passagain === '') {
    redirect('profile/view/' . $userId, __('Missing Form Data'), 'info');
}

if (strlen($chpassword) < 6) {
    redirect('profile/view/' . $userId, __('Password Short'), 'info');
}

if ($chpassword !== $passagain) {
    redirect('profile/view/' . $userId, __('Passwords Not Match'), 'info');
}

// ------------------------------------------------------------------
// Update password + rotate secret, then force logout
// ------------------------------------------------------------------
$hash   = password_hash($chpassword, PASSWORD_BCRYPT);
$secret = mksecret();

DB::run(
    'UPDATE users SET password = ?, secret = ? WHERE id = ?',
    [$hash, $secret, $userId]
);

redirect('authorise/logout', __('Password Changed Ok'), 'success');