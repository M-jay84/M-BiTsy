<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Finalise password recovery – validate secret and set new password.
 *
 * Route: /recover/confirmok/{id}/{secret}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// Already logged in? No need to recover
if (Auth::check()) {
    redirect('home', __('Already Logged'), 'info');
}

$id     = (int) router_param(0, 0);
$secret = (string) router_param(1, '');

// ------------------------------------------------------------------
// Validate route params
// ------------------------------------------------------------------
if ($id < 1 || strlen($secret) !== 20) {
    redirect('recover/view', __('Nothing Found'), 'info');
}

if (!is_post()) {
    redirect('recover/confirm/' . $id . '/' . $secret, __('Invalid Request'), 'info');
}

csrf_verify()
    || redirect('recover/confirm/' . $id . '/' . $secret, __('Invalid Request'), 'info');

// ------------------------------------------------------------------
// Validate passwords
// ------------------------------------------------------------------
$password  = input_string('password');
$password1 = input_string('password1');

if ($password === '' || $password1 === '') {
    redirect('recover/confirm/' . $id . '/' . $secret, __('Missing Form Data'), 'info');
}

if ($password !== $password1) {
    redirect('recover/confirm/' . $id . '/' . $secret, __('Password No Match'), 'info');
}

if (strlen($password) < 6) {
    redirect('recover/confirm/' . $id . '/' . $secret, __('Password Short'), 'info');
}

// ------------------------------------------------------------------
// Verify secret matches the user
// ------------------------------------------------------------------
$count = (int) DB::run(
    'SELECT COUNT(id) FROM users WHERE id = ? AND secret = ?',
    [$id, $secret]
)->fetchColumn();

if ($count !== 1) {
    redirect('recover/view', __('No Such User'), 'info');
}

// ------------------------------------------------------------------
// Set new password + rotate secret
// ------------------------------------------------------------------
$newSecret = mksecret();
$hash      = password_hash($password, PASSWORD_BCRYPT);

DB::run(
    'UPDATE users SET password = ?, secret = ? WHERE id = ? AND secret = ?',
    [$hash, $newSecret, $id, $secret]
);

redirect('authorise/login', __('Password Changed Ok'), 'success');