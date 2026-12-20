<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Process password-recovery request.
 *
 * Looks up the account by e-mail, stores a new secret, and sends
 * a recovery link. Does not reveal whether the e-mail exists beyond
 * the explicit “not found” redirect already present.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\TTMail;

// Already logged in? No need to recover
if (Auth::check()) {
    redirect('home', __('Already Logged'), 'info');
}

if (!is_post()) {
    redirect('recover/view', __('Invalid Request'), 'info');
}

csrf_verify() || redirect('recover/view', __('Invalid Request'), 'info');

// ------------------------------------------------------------------
// Captcha + email validation
// ------------------------------------------------------------------
captcha_response($_POST['cf-turnstile-response'] ?? '');

$email = input_email('email', 'recover/view', false);

// ------------------------------------------------------------------
// Look up the account
// ------------------------------------------------------------------
$arr = DB::run(
    'SELECT id, username, email FROM users WHERE email = ?',
    [$email]
)->fetch(PDO::FETCH_ASSOC);

if (!$arr) {
    redirect('recover/view', __('Email Address Not Found'), 'info');
}

// ------------------------------------------------------------------
// Generate secret, send recovery email, store secret
// ------------------------------------------------------------------
$sec      = mksecret();
$id       = (int) $arr['id'];
$username = (string) $arr['username'];

(new TTMail())->sendTemplate(
    $email,
    (CONFIG['SITENAME'] ?? '') . ' password recovery',
    'recover',
    [
        'username'    => $username,
        'usersip'     => $_SERVER['REMOTE_ADDR'] ?? '',
        'usersid'     => (string) $id,
        'userssecret' => $sec,
    ]
);

DB::run(
    'UPDATE users SET secret = ? WHERE email = ?',
    [$sec, $email]
);

redirect('authorise/login', sprintf(__('Mail Recover'), $email), 'success');