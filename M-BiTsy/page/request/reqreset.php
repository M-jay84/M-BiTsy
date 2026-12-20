<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Reset a filled request (staff, owner, or filler).
 *
 * Route: /request/reqreset/{requestId}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$requestId = (int) router_param(0, 0);

if ($requestId < 1) {
    redirect('request/view', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Load + permission check
// ------------------------------------------------------------------
$row = DB::run(
    'SELECT userid, filledby FROM requests WHERE id = ?',
    [$requestId]
)->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    redirect('request/view', __('Nothing Found'), 'info');
}

$uid = Auth::id();
$ok  = Auth::isStaff()
    || $uid === (int) $row['userid']
    || $uid === (int) $row['filledby'];

if (!$ok) {
    redirect('request/view', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Clear filled status
// ------------------------------------------------------------------
DB::run(
    "UPDATE requests SET filled = '', filledby = 0, done = NULL WHERE id = ?",
    [$requestId]
);

redirect('request/view', __('Success'), 'success');