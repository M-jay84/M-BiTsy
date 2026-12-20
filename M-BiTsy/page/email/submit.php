<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Send a mass e-mail to selected user groups (staff only).
 *
 * Runs without time limit; logs the action afterwards.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\TTMail;
use Backend\Libs\Helpers\GroupsHelper;
use Backend\Libs\Helpers\LogsHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('email/view', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Collect input
// ------------------------------------------------------------------
$currentUser = Auth::user();
set_time_limit(0);

$subject = input_string('subject');
$body    = format_comment((string) ($_POST['body'] ?? ''));

if ($subject === '' || $body === '') {
    redirect('email/view', __('Missing Form Data'), 'info');
}

$groups = (string) input_multi_ids('groups');

if ($groups === '') {
    redirect('email/view', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Build log message listing target classes
// ------------------------------------------------------------------
$msgLog  = __('Sent To Classes') . ': ';
$resLog  = GroupsHelper::fetchlevel($groups);

foreach ($resLog as $rowLog) {
    $msgLog .= ($rowLog['level'] ?? '') . ', ';
}

// ------------------------------------------------------------------
// Send to every enabled, confirmed user in the selected classes
// ------------------------------------------------------------------
$res = DB::run(
    "SELECT u.email
     FROM users u
     LEFT JOIN `groups` g ON u.class = g.group_id
     WHERE u.enabled = 'yes'
       AND u.status = 'confirmed'
       AND u.class IN ($groups)",
);

while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
    $mailer = new TTMail();
    $html   = TTMail::style($body);
    $mailer->send((string) $row['email'], $subject, $html);
}

LogsHelper::write(
    'Mass E-Mail by ' . ($currentUser->username ?? '') . ' ' . $msgLog
);

redirect('email/view', __('Mass Mail Sent'), 'success');