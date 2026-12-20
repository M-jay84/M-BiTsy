<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bulk-clear active warnings for selected users (staff only).
 * Route: /warning/adminsubmit
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\CleanupHelper;
use Backend\Libs\Helpers\LogsHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('warning/admin', __('Invalid Request'), 'info');
}

// Collect and sanitise selected user IDs
$ids = (string) input_multi_ids('ids');

if ($ids === '') {
    redirect('warning/admin', __('Nothing Selected'), 'info');
}

// Deactivate all active warnings for the selected users
DB::run(
    "UPDATE warnings SET active = 'no'
     WHERE active = 'yes' AND userid IN ($ids)"
);

// Re-apply warning ladder for each user (may clear warned / downloadban flags)
foreach ([$ids] as $uid) {
    CleanupHelper::applyWarningLadder((int) $uid);
}

$staff = Auth::user();
LogsHelper::write(
    ($staff->username ?? 'Staff') . ' bulk-cleared active warnings for users: ' . $ids
);

redirect('warning/admin', __('Warnings cleared successfully'), 'success');