<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a bonus option (staff only).
 *
 * Route: /bonus/delete/{id}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::check() || !Auth::isStaff()) {
    redirect('bonus/view', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Route param + validation
// ------------------------------------------------------------------
$id = (int) router_param(0, 0);

if ($id < 1) {
    redirect('bonus/view', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Delete the bonus option
// ------------------------------------------------------------------
DB::run('DELETE FROM bonus WHERE id = ?', [$id]);

redirect('bonus/view', __('Success'), 'success');