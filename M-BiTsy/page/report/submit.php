<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Submit a content report (user, torrent, comment, forum, req, other).
 *
 * Prevents duplicate reports of the same target by the same user.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$currentUser = Auth::user();

if (!is_post()) {
    redirect('home', __('Nothing Selected'), 'info');
}

csrf_verify() || redirect('home', __('Invalid Request'), 'info');

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$id     = input_int('id', 0);
$type   = input_string('type');
$reason = input_string('reason');
$postId = input_int('postid', 0);

$allowed = ['user', 'torrent', 'comment', 'forum', 'req', 'other'];

if (!in_array($type, $allowed, true)) {
    redirect('home', __('Action Failed'), 'info');
}

// ------------------------------------------------------------------
// Permission checks per type
// ------------------------------------------------------------------
if ($type === 'user' && ($currentUser->view_users ?? '') !== 'yes' && (int) $currentUser->id !== $id) {
    redirect('home', __('No User View'), 'info');
}

if ($type === 'torrent' && ($currentUser->view_torrents ?? '') !== 'yes' && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('home', __('No Torrent View'), 'info');
}

if ($type === 'forum' && ($currentUser->view_forum ?? '') !== 'yes') {
    redirect('home', __('Forum Banned'), 'info');
}

if ($reason === '' || ($id < 1 && $postId < 1)) {
    redirect('home', __('You Must Enter A Reason'), 'info');
}

// ------------------------------------------------------------------
// Prevent duplicate reports of the same target by the same user
// ------------------------------------------------------------------
$exists = (int) DB::run(
    'SELECT COUNT(id) FROM reports WHERE addedby = ? AND votedfor = ? AND type = ?',
    [(int) $currentUser->id, $id, $type]
)->fetchColumn();

if ($exists > 0) {
    redirect('home', __('You Have Already Reported'), 'info');
}

// ------------------------------------------------------------------
// Insert the report
// ------------------------------------------------------------------
$xtra = ($type === 'forum') ? $postId : 0;

DB::run(
    'INSERT INTO reports (addedby, votedfor, votedfor_xtra, type, reason)
     VALUES (?, ?, ?, ?, ?)',
    [(int) $currentUser->id, $id, $xtra, $type, $reason]
);

redirect('home', __('Report Success'), 'success');