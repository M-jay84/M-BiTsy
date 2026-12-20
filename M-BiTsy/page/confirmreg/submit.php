<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bulk confirm or delete pending registrations (staff only).
 *
 * Expects POST with CSRF token, action (confirm|delete), and ids[].
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('confirmreg/view', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Collect input
// ------------------------------------------------------------------
$idList = input_multi_ids('ids');
$action = input_string('action');

if ($idList === '') {
    redirect('confirmreg/view', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Delete selected pending accounts
// ------------------------------------------------------------------
if ($action === 'delete') {
    DB::run(
        "DELETE FROM users
         WHERE status = ?
           AND invited_by = ?
           AND id IN ($idList)",
        ['pending', 0]
    );

    redirect('confirmreg/view', __('Delete Complete'), 'success');
}

// ------------------------------------------------------------------
// Default: confirm selected accounts
// ------------------------------------------------------------------
DB::run(
    "UPDATE users
     SET status = ?
     WHERE status = ?
       AND invited_by = ?
       AND id IN ($idList)",
    ['confirmed', 'pending', 0]
);

redirect('confirmreg/view', __('Action Complete'), 'success');