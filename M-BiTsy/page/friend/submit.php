<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Add or remove a friend / enemy.
 *
 * Route: /friend/submit/{targetId}/{friend|enemy}/{del?}
 *
 * - del=1 → remove the relationship
 * - otherwise → add (if not already present)
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$targetId = (int) router_param(0, 0);
$type     = (string) router_param(1, 'friend'); // friend | enemy
$del      = (string) router_param(2, '') === '1';

if ($targetId < 1 || !in_array($type, ['friend', 'enemy'], true)) {
    redirect('home', __('Missing ID'), 'info');
}

$uid = (int) Auth::id();

// Cannot friend/enemy yourself
if ($targetId === $uid) {
    redirect('profile/view/' . $uid, __('Action Failed'), 'info');
}

// ------------------------------------------------------------------
// Delete
// ------------------------------------------------------------------
if ($del) {
    DB::run(
        'DELETE FROM friends WHERE userid = ? AND friendid = ? AND friend = ?',
        [$uid, $targetId, $type]
    );

    redirect('friend/view/' . $uid . '/' . $type, __('Delete Complete'), 'success');
}

// ------------------------------------------------------------------
// Add (if not already present)
// ------------------------------------------------------------------
$exists = (int) DB::run(
    'SELECT COUNT(*) FROM friends WHERE userid = ? AND friendid = ? AND friend = ?',
    [$uid, $targetId, $type]
)->fetchColumn();

if ($exists > 0) {
    redirect('friend/view/' . $uid . '/' . $type, __('Already There'), 'info');
}

DB::run(
    'INSERT INTO friends (userid, friendid, friend) VALUES (?, ?, ?)',
    [$uid, $targetId, $type]
);

redirect('friend/view/' . $uid . '/' . $type, __('Success'), 'success');