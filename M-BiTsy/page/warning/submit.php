<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Add a new warning to a user (staff only).
 * Route: /warning/submit/{userId}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\CleanupHelper;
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
$expiry = input_int('expiry', 30);
$type   = trim(input_string('type')) ?: 'Manual';

if ($reason === '' || $expiry < 1) {
    redirect('warning/view/' . $userId, __('Missing Form Data'), 'info');
}

$nowDate    = date('Y-m-d H:i:s') ?? date('Y-m-d H:i:s');
$expireTime = date('Y-m-d H:i:s', (int) (time() ?? time()) + 86400 * $expiry);

// Insert the warning
DB::run(
    'INSERT INTO warnings (userid, reason, added, expiry, warnedby, type, active)
     VALUES (?, ?, ?, ?, ?, ?, ?)',
    [$userId, $reason, $nowDate, $expireTime, (int) $currentUser->id, $type, 'yes']
);

// Notify the user via PM
MessagesHelper::newinsert([
    'sender'   => 0,
    'receiver' => $userId,
    'added'    => $nowDate,
    'subject'  => __('New Warning'),
    'msg'      => $reason . "\n\nExpires: " . $expireTime,
    'unread'   => 'yes',
    'location' => 'in',
]);

// Apply warning ladder (may set warned / downloadban / disable)
CleanupHelper::applyWarningLadder($userId);

LogsHelper::write(
    $currentUser->username . " warned user #{$userId} ({$type}): {$reason}"
);

redirect('warning/view/' . $userId, __('Success'), 'success');