<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a shoutbox message.
 *
 * Staff/mods can delete any; authors can delete their own.
 *
 * Route: /shoutbox/delete/{id}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

$id = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check() || $id < 1) {
    redirect('home', __('No Permission'), 'info');
}

$user = Auth::user();

// ------------------------------------------------------------------
// Ownership / staff check
// ------------------------------------------------------------------
$owner = (string) DB::run(
    'SELECT user FROM shoutbox WHERE msgid = ?',
    [$id]
)->fetchColumn();

$isStaff = ($user->edit_users ?? '') === 'yes' || Auth::isStaff();

if (!$isStaff && (string) $user->username !== $owner) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Delete + log
// ------------------------------------------------------------------
DB::run('DELETE FROM shoutbox WHERE msgid = ?', [$id]);
LogsHelper::write('Shout #' . $id . ' deleted by ' . $user->username);

redirect('home', __('Action Complete'), 'success');