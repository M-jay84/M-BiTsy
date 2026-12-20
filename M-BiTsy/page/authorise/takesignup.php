<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Processes the registration form.
 *
 * Supports both free registration and invite-based completion of a pending row.
 * Performs extensive validation, uniqueness checks, and optional e-mail confirmation.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Ip;
use Backend\Libs\TTMail;
use Backend\Libs\Helpers\BansHelper;
use Backend\Libs\Helpers\MessagesHelper;

if (Auth::check()) {
    redirect('home', __('Already Logged'), 'info');
}

if (!empty(CONFIG['IPCHECK'])) {
    Ip::checkIP();
}

if (!is_post()) {
    redirect('authorise/signup');
}

// ------------------------------------------------------------------
// CSRF + captcha
// ------------------------------------------------------------------
csrf_verify() || redirect('authorise/signup', __('Invalid Request'), 'info');

captcha_response(
    $input['cf-turnstile-response'] ?? ($_POST['cf-turnstile-response'] ?? '')
);

// ------------------------------------------------------------------
// Collect and normalise input
// ------------------------------------------------------------------
$data = [
    'passagain' => input_string('passagain'),
    'invite'    => input_int('invite', 0),
    'username'  => input_string('wantusername'),
    'email'     => input_string('email'),
    'password'  => input_string('wantpassword'),
    'country'   => input_int('country', 0),
    'gender'    => input_string('gender'),
    'client'    => input_string('client'),
    'age'       => input_int('age', 0),
    'secret'    => input_string('secret'),
];

// ------------------------------------------------------------------
// Validate invite (if supplied)
// ------------------------------------------------------------------
$inviteRowId = 0;

if ($data['invite'] > 0 && strlen($data['secret']) === 20) {
    $row = DB::run(
        'SELECT id FROM users WHERE id = ? AND secret = ?',
        [$data['invite'], $data['secret']]
    )->fetch(PDO::FETCH_ASSOC);

    $inviteRowId = (int) ($row['id'] ?? 0);
}

// ------------------------------------------------------------------
// Basic field validation
// ------------------------------------------------------------------
if ($data['password'] === '' || ($data['email'] === '' && !$inviteRowId) || $data['username'] === '') {
    redirect('authorise/signup', __('Dont Leave Any Field Blank'), 'info');
}

if (strlen($data['username']) > 25) {
    redirect('authorise/signup', sprintf(__('Username Too Long'), 25), 'info');
}

if ($data['password'] !== $data['passagain']) {
    redirect('authorise/signup', __('Passwords Not Match'), 'info');
}

if (strlen($data['password']) < 8) {
    redirect('authorise/signup', sprintf(__('Pass Too Short 2'), 8), 'info');
}

if ($data['password'] === $data['username']) {
    redirect('authorise/signup', __('Pass Cant Match Username'), 'info');
}

if (!preg_match('/^[a-z0-9 .\-]+$/i', $data['username'])) {
    redirect('authorise/signup', __('Invalid Name'), 'info');
}

if (!$inviteRowId && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    redirect('authorise/signup', __('Invalid Email'), 'info');
}

// ------------------------------------------------------------------
// Site capacity & e-mail ban checks (only for free registrations)
// ------------------------------------------------------------------
$memberCount = (int) DB::run('SELECT COUNT(id) FROM users')->fetchColumn();

if (!$inviteRowId) {
    $maxUsers = (int) (CONFIG['MAXUSERS'] ?? PHP_INT_MAX);

    if ($memberCount >= $maxUsers) {
        redirect('home', __('Site Full Limit Reached Msg'), 'info');
    }

    if (BansHelper::isEmailBanned($data['email'])) {
        redirect('authorise/signup', __('Email Banned Or In Use'), 'info');
    }
}

// ------------------------------------------------------------------
// Username uniqueness
// ------------------------------------------------------------------
$taken = (int) DB::run(
    'SELECT id FROM users WHERE username = ?',
    [$data['username']]
)->fetchColumn();

if ($taken !== 0) {
    redirect(
        'authorise/signup',
        sprintf(__('Username Inuse S'), $data['username']),
        'info'
    );
}

// ------------------------------------------------------------------
// Prepare credentials
// ------------------------------------------------------------------
$secret  = mksecret();
$hash    = password_hash($data['password'], PASSWORD_BCRYPT);
$passkey = md5($data['username'] . uniqid((string) mt_rand(), true) . $secret);

// ------------------------------------------------------------------
// Invite path – complete an existing pending row
// ------------------------------------------------------------------
if ($inviteRowId > 0) {
    DB::run(
        'UPDATE users
         SET username = ?, password = ?, class = ?, secret = ?, status = ?,
             added = ?, passkey = ?
         WHERE id = ?',
        [
            $data['username'],
            $hash,
            1,
            $secret,
            'confirmed',
            date('Y-m-d H:i:s'),
            $passkey,
            $inviteRowId,
        ]
    );

    MessagesHelper::newinsert([
        'sender'   => 0,
        'receiver' => $inviteRowId,
        'added'    => date('Y-m-d H:i:s'),
        'subject'  => __('Welcome'),
        'msg'      => CONFIG['WELCOMEPM_MSG'] ?? '',
        'unread'   => 'yes',
        'location' => 'in',
    ]);

    DB::run(
        'INSERT INTO shoutbox (userid, date, user, message) VALUES (?, ?, ?, ?)',
        [0, date('Y-m-d H:i:s'), 'System', 'New user: ' . $data['username'] . ' has joined.']
    );

    redirect('authorise/login', __('Account Activated'), 'success');
}

// ------------------------------------------------------------------
// Free registration path
// ------------------------------------------------------------------
$status = (!empty(CONFIG['CONFIRMEMAIL']) || !empty(CONFIG['ACONFIRM']))
    ? 'pending'
    : 'confirmed';

$class = ($memberCount === 0) ? 7 : 1; // First user becomes admin

DB::run(
    'INSERT INTO users (
        username, password, secret, email, status, added, last_login, last_access,
        age, country, gender, client, stylesheet, language, class, ip, passkey
     ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
    [
        $data['username'],
        $hash,
        $secret,
        $data['email'],
        $status,
        date('Y-m-d H:i:s'),
        date('Y-m-d H:i:s'),
        date('Y-m-d H:i:s'),
        $data['age'],
        $data['country'],
        $data['gender'],
        $data['client'],
        CONFIG['DEFAULTTHEME'] ?? '',
        CONFIG['DEFAULTLANG'] ?? '',
        $class,
        Ip::getIP(),
        $passkey,
    ]
);

$id = (int) DB::lastInsertId();

// Welcome message + shoutbox announcement
DB::run(
    'INSERT INTO shoutbox (userid, date, user, message) VALUES (?, ?, ?, ?)',
    [0, date('Y-m-d H:i:s'), 'System', 'New user: ' . $data['username'] . ' has joined.']
);

MessagesHelper::newinsert([
    'sender'   => 0,
    'receiver' => $id,
    'added'    => date('Y-m-d H:i:s'),
    'subject'  => __('Welcome'),
    'msg'      => CONFIG['WELCOMEPM_MSG'] ?? '',
    'unread'   => 'yes',
    'location' => 'in',
]);

// ------------------------------------------------------------------
// Optional e-mail confirmation / admin approval
// ------------------------------------------------------------------
if (!empty(CONFIG['CONFIRMEMAIL']) || !empty(CONFIG['ACONFIRM'])) {
    $mail = new TTMail();

    if (!empty(CONFIG['ACONFIRM'])) {
        $mail->sendTemplate(
            $data['email'],
            'Your ' . (CONFIG['SITENAME'] ?? '') . ' User Account',
            'signup_wait'
        );
        $messgae = __('Account Created Wait Admin');
    } else {
        $mail->sendTemplate(
            $data['email'],
            'Your ' . (CONFIG['SITENAME'] ?? '') . ' User Account',
            'signup_confirm',
            ['id' => $id, 'secret' => $secret]
        );
        $messgae = __('Account Created confirm Email');
    }

    redirect(
        'authorise/login',
        __('A Confirmation Email Has Been Sent') . ' (' . e($data['email']) . '). ' .
        $messgae,
        'success'
    );
}

redirect('authorise/login', __('Account Activated'), 'success');