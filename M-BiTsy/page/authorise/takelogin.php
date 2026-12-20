<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Processes the login form submission.
 *
 * - Verifies CSRF + captcha.
 * - Validates credentials with password_verify().
 * - Checks account status / enabled flag.
 * - Regenerates session ID and sets the authentication cookie.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (Auth::check()) {
    redirect('home', __('Already Logged'), 'info');
}

if (!is_post()) {
    redirect('authorise/login');
}

// ------------------------------------------------------------------
// CSRF + captcha
// ------------------------------------------------------------------
csrf_verify() || redirect('authorise/login', __('Invalid Request'), 'info');

captcha_response(
    $input['cf-turnstile-response'] ?? ($_POST['cf-turnstile-response'] ?? '')
);

// ------------------------------------------------------------------
// Collect credentials
// ------------------------------------------------------------------
$username = input_string('username');
$password = input_string('password');
$remember = !empty($input['remember']) || !empty($_POST['remember']);

if ($username === '' || $password === '') {
    redirect('authorise/login', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Look up user and verify password
// ------------------------------------------------------------------
$user = DB::run(
    'SELECT id, username, password, secret, passkey, status, enabled, class
     FROM users
     WHERE username = ?',
    [$username]
)->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, (string) $user['password'])) {
    redirect('authorise/login', __('Login Incorrect'), 'info');
}

if (($user['status'] ?? '') === 'pending') {
    redirect('authorise/login', __('Account Pending'), 'info');
}

if (($user['enabled'] ?? '') === 'no') {
    redirect('authorise/login', __('Account Disabled'), 'info');
}

// ------------------------------------------------------------------
// Prevent session fixation, then log in
// ------------------------------------------------------------------
session_regenerate_id(true);

// Log the user in (remember for 90 days if requested)
Auth::loginUser($user, $remember ? 90 : 0);

// Update last login timestamp
DB::run(
    'UPDATE users SET last_login = ? WHERE id = ?',
    [date('Y-m-d H:i:s'), (int) $user['id']]
);

redirect('home', __('Success'), 'success');