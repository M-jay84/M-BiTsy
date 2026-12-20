<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Force-run the site cleanup task (staff only).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\CleanupHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// Reset the last-run timestamp so the scheduler treats this as a fresh run
DB::run(
    'UPDATE tasks SET last_time = ? WHERE task = ?',
    [time() ?? time(), 'cleanup']
);

// Execute the full cleanup suite
CleanupHelper::run();

redirect('admin/admincp', __('Force Clean Completed'), 'success');