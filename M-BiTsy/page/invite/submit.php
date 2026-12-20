<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Process a member invite submission.
 *
 * Creates a pending user row, decrements the inviter’s invite count,
 * and sends the invitation e-mail.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\TTMail;
use Backend\Libs\Helpers\BansHelper;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('invite/home', __('Invalid Request'), 'info');
}

$currentUser = Auth::user();

if ((int) ($currentUser->invites ?? 0) < 1) {
    redirect('invite/home', __('No Invites'), 'info');
}

// ------------------------------------------------------------------
// Validate email
// ------------------------------------------------------------------
$email = input_email('email', 'invite/home', false);

if (BansHelper::isEmailBanned($email)) {
    redirect('invite/home', __('Email Banned Or In Use'), 'info');
}

// ------------------------------------------------------------------
// Create pending user account
// ------------------------------------------------------------------
$secret   = mksecret();
$username = 'invite_' . mksecret(20);

DB::run(
    'INSERT INTO users (username, secret, email, status, invited_by, added, stylesheet, language)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
    [
        $username,
        $secret,
        $email,
        'pending',
        (int) $currentUser->id,
        date('Y-m-d H:i:s'),
        CONFIG['DEFAULTTHEME'] ?? '',
        CONFIG['DEFAULTLANG'] ?? '',
    ]
);

$newId    = (int) DB::lastInsertId();
$invitees = trim(($currentUser->invitees ?? '') . ' ' . $newId);

// ------------------------------------------------------------------
// Decrement invites and record the invitee (race-safe with invites > 0)
// ------------------------------------------------------------------
DB::run(
    'UPDATE users SET invites = invites - 1, invitees = ? WHERE id = ? AND invites > 0',
    [$invitees, (int) $currentUser->id]
);

// ------------------------------------------------------------------
// Send invitation e-mail
// ------------------------------------------------------------------
$mess  = strip_tags((string) ($_POST['mess'] ?? ''));
$names = CONFIG['SITENAME'] ?? '';

(new TTMail())->sendTemplate(
    $email,
    $names . ' ' . __('User Registration Confirmation'),
    'invite',
    [
        'username' => (string) $currentUser->username,
        'email'    => $email,
        'mess'     => $mess,
        'id'       => (string) $newId,
        'secret'   => $secret,
    ]
);

redirect(
    'invite/home',
    __('A Confirmation Email Has Been Sent') . ' (' . e($email) . '). ' .
    __('Account Confirm Sent To Addy Rest'),
    'success'
);