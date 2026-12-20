<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Mark a request as filled with a URL and notify the requester.
 *
 * Route: /request/reqfilled/{requestId}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\MessagesHelper;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (empty(CONFIG['REQUESTSON'])) {
    redirect('home', __('Req Off'), 'info');
}

$requestId = (int) router_param(0, 0);
$filledUrl = trim((string) (is_post() ? input_string('filledurl') : get('filledurl', '')));

if ($requestId < 1 || $filledUrl === '') {
    redirect('request/view', __('Missing Form Data'), 'info');
}

if (!filter_var($filledUrl, FILTER_VALIDATE_URL)) {
    redirect('request/view', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Load request
// ------------------------------------------------------------------
$row = DB::run(
    'SELECT id, userid, request, filled FROM requests WHERE id = ?',
    [$requestId]
)->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    redirect('request/view', __('Nothing Found'), 'info');
}

// Already filled?
if (trim((string) ($row['filled'] ?? '')) !== '') {
    redirect('request/view', __('Already There'), 'info');
}

// ------------------------------------------------------------------
// Mark as filled + notify owner
// ------------------------------------------------------------------
DB::run(
    'UPDATE requests SET filled = ?, filledby = ?, done = ? WHERE id = ?',
    [$filledUrl, Auth::id(), date('Y-m-d H:i:s'), $requestId]
);

MessagesHelper::newinsert([
    'sender'   => 0,
    'receiver' => (int) $row['userid'],
    'added'    => date('Y-m-d H:i:s'),
    'subject'  => __('Your Request Filled'),
    'msg'      => 'Request #' . $requestId . ' (' . ($row['request'] ?? '') . ') filled: ' . $filledUrl,
    'unread'   => 'yes',
    'location' => 'in',
]);

redirect('request/view', __('Success'), 'success');