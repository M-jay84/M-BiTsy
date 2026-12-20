<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Disable / ban a user (staff only).
 * Route: /warning/ban/{userId}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;
use Backend\Libs\Helpers\MessagesHelper;

$currentUser = Auth::user();
$userId      = (int) router_param(0, 0);

if (!Auth::check() || !Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if ($userId < 1) {
    redirect('home', __('Missing ID'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('warning/view/' . $userId, __('Invalid Request'), 'info');
}

$reason = trim(input_string('reason'));
if ($reason === '') {
    redirect('warning/view/' . $userId, __('Missing Form Data'), 'info');
}

$nowDate = date('Y-m-d H:i:s') ?? date('Y-m-d H:i:s');
$mod     = date('d/m/Y') . " - Disabled by {$currentUser->username}. Reason: {$reason}\n";

// Disable account and prepend mod comment
DB::run(
    "UPDATE users
     SET enabled = 'no',
         modcomment = CONCAT(?, IFNULL(modcomment, ''))
     WHERE id = ?",
    [$mod, $userId]
);

// Notify the user via PM
MessagesHelper::newinsert([
    'sender'   => 0,
    'receiver' => $userId,
    'added'    => $nowDate,
    'subject'  => 'Account Disabled',
    'msg'      => "Your account has been disabled.\n\nReason: {$reason}",
    'unread'   => 'yes',
    'location' => 'in',
]);

LogsHelper::write(
    "{$currentUser->username} disabled user #{$userId}. Reason: {$reason}"
);

redirect('warning/view/' . $userId, __('User disabled'), 'success');