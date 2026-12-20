<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create a new torrent request.
 *
 * Route: /request/confirmreq (POST)
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (empty(CONFIG['REQUESTSON'])) {
    redirect('home', __('Req Off'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('request/view', __('Invalid Request'), 'info');
}

$user = Auth::user();

if (($user->view_torrents ?? '') !== 'yes') {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$title = trim(input_string('requesttitle'));
$cat   = input_int('cat', 0);
$descr = trim(input_string('descr'));

if ($title === '' || $cat < 1) {
    redirect('request/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Limit non-staff to one request per day
// ------------------------------------------------------------------
$today = (int) DB::run(
    'SELECT COUNT(*) FROM requests WHERE userid = ? AND added >= DATE_SUB(?, INTERVAL 1 DAY)',
    [Auth::id(), date('Y-m-d H:i:s')]
)->fetchColumn();

if ($today > 0 && !Auth::isStaff()) {
    redirect('request/view', __('Please Wait'), 'info');
}

// ------------------------------------------------------------------
// Insert request (hits starts at 1 because the creator auto-votes)
// ------------------------------------------------------------------
DB::run(
    'INSERT INTO requests (userid, request, descr, added, hits, cat, comments)
     VALUES (?, ?, ?, ?, 1, ?, 0)',
    [Auth::id(), $title, $descr, date('Y-m-d H:i:s'), $cat]
);

$newId = (int) DB::lastInsertId();

// Auto-vote for the creator
DB::run(
    'INSERT INTO addedrequests (requestid, userid) VALUES (?, ?)',
    [$newId, Auth::id()]
);

LogsHelper::write(
    $title . ' was added to Requests by ' . ($user->username ?? '')
);

redirect('request/view', __('Success'), 'success');