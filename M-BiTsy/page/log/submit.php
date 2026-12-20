<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bulk-delete site log entries (staff only).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('log/view', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Collect IDs and delete
// ------------------------------------------------------------------
$idList = input_multi_ids('ids');

if ($idList === '') {
    redirect('log/view', __('Nothing Selected'), 'info');
}

DB::run("DELETE FROM log WHERE id IN ($idList)");

redirect('log/view', __('Delete Complete'), 'success');