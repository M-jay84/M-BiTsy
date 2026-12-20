<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Soft-delete (deactivate) selected warnings for a user (staff only).
 * Route: /warning/delete/{userId}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\CleanupHelper;

$userId = (int) router_param(0, 0);

if (!Auth::check() || !Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if ($userId < 1) {
    redirect('home', __('Missing ID'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('warning/view/' . $userId, __('Invalid Request'), 'info');
}

// Collect and sanitise selected warning IDs
$ids = input_multi_ids('ids');

if ($ids === '') {
    redirect('warning/view/' . $userId, __('Nothing Selected'), 'info');
}

// Deactivate selected warnings
DB::run(
    "UPDATE warnings SET active = 'no'
     WHERE userid = ? AND id IN ($ids)",
    [$userId]
);

// Re-apply warning ladder (may clear warned / downloadban flags)
CleanupHelper::applyWarningLadder($userId);

redirect('warning/view/' . $userId, __('Delete Complete'), 'success');