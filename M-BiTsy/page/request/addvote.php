<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Vote for a torrent request.
 *
 * Route: /request/addvote/{requestId}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (empty(CONFIG['REQUESTSON'])) {
    redirect('home', __('Req Off'), 'info');
}

if ((Auth::user()->view_torrents ?? '') !== 'yes') {
    redirect('home', __('No Permission'), 'info');
}

$requestId = (int) router_param(0, 0);

if ($requestId < 1) {
    redirect('request/view', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Request must exist
// ------------------------------------------------------------------
$exists = (int) DB::run(
    'SELECT COUNT(*) FROM requests WHERE id = ?',
    [$requestId]
)->fetchColumn();

if ($exists < 1) {
    redirect('request/view', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Already voted?
// ------------------------------------------------------------------
$voted = (int) DB::run(
    'SELECT COUNT(*) FROM addedrequests WHERE requestid = ? AND userid = ?',
    [$requestId, Auth::id()]
)->fetchColumn();

if ($voted > 0) {
    redirect('request/view', __('Already There'), 'info');
}

// ------------------------------------------------------------------
// Record vote + bump hit counter
// ------------------------------------------------------------------
DB::run(
    'INSERT INTO addedrequests (requestid, userid) VALUES (?, ?)',
    [$requestId, Auth::id()]
);

DB::run(
    'UPDATE requests SET hits = hits + 1 WHERE id = ?',
    [$requestId]
);

redirect('request/view', __('Success'), 'success');