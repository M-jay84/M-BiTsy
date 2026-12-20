<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Permanently delete a user account (staff with delete_users only).
 *
 * Route: /profile/delete/{id} (POST)
 *
 * Removes related warnings, ratings, peers, reports, readposts, snatches.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

$currentUser = Auth::user();
$id          = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check() || !Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if ($id < 1) {
    redirect('home', __('Nothing Selected'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('profile/view/' . $id, __('Invalid Request'), 'info');
}

if (empty($currentUser->delete_users) || ($currentUser->delete_users ?? '') !== 'yes') {
    redirect('profile/view/' . $id, __('No Permission'), 'info');
}

// Cannot delete yourself
if ((int) $currentUser->id === $id) {
    redirect('profile/view/' . $id, __('You Cant Delete Admin'), 'info');
}

$delreason = trim(input_string('delreason'));

if ($delreason === '') {
    redirect('profile/view/' . $id, __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Delete account + related rows
// ------------------------------------------------------------------
DB::run('DELETE FROM users WHERE id = ?', [$id]);
DB::run('DELETE FROM warnings WHERE userid = ?', [$id]);
DB::run('DELETE FROM ratings WHERE user = ?', [$id]);
DB::run('DELETE FROM peers WHERE userid = ?', [$id]);
DB::run('DELETE FROM reports WHERE votedfor = ? AND type = ?', [$id, 'user']);
DB::run('DELETE FROM forum_readposts WHERE userid = ?', [$id]);
DB::run('DELETE FROM snatched WHERE uid = ?', [$id]);

LogsHelper::write(
    ($currentUser->username ?? 'Staff') . ' deleted account id ' . $id . ': ' . $delreason
);

redirect('users/members', __('Delete Complete'), 'success');