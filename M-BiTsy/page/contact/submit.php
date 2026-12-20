<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Handle contact-staff form submission.
 *
 * - CSRF + captcha required
 * - Subject ≥ 5 chars, message ≥ 10 chars
 * - Flood limit: 1 message per 10 minutes (per user or session for guests)
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!is_post() || !csrf_verify()) {
    redirect('contact/view', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Captcha + input validation
// ------------------------------------------------------------------
captcha_response($_POST['cf-turnstile-response'] ?? '');

$subject = trim(input_string('subject'));
$msg     = trim(input_string('msg'));

if ($subject === '' || $msg === '') {
    redirect('contact/view', __('Missing Form Data'), 'info');
}

if (mb_strlen($subject) < 5 || mb_strlen($msg) < 10) {
    redirect('contact/view', __('Small Input'), 'info');
}

// ------------------------------------------------------------------
// Flood limit: 1 message per 10 minutes
// ------------------------------------------------------------------
$uid   = (int) Auth::id();
$since = date('Y-m-d H:i:s', time() - 600);

if ($uid > 0) {
    $recent = (int) DB::run(
        'SELECT COUNT(*) FROM staffmessages WHERE sender = ? AND added > ?',
        [$uid, $since]
    )->fetchColumn();
} else {
    // Guests: rely on captcha + session throttle
    $recent = ((int) ($_SESSION['contact_last'] ?? 0) > time() - 600) ? 1 : 0;
}

if ($recent > 0) {
    redirect('contact/view', __('Please Wait'), 'info');
}

// ------------------------------------------------------------------
// Store message
// ------------------------------------------------------------------
DB::run(
    'INSERT INTO staffmessages (sender, added, msg, subject, answered, answeredby)
     VALUES (?, ?, ?, ?, 0, 0)',
    [$uid, date('Y-m-d H:i:s'), $msg, $subject]
);

$_SESSION['contact_last'] = time();

redirect('home', __('Success'), 'success');