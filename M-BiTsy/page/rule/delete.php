<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a site rule (staff only).
 *
 * Route: /rule/delete/{id}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

$currentUser = Auth::user();
$id          = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (!Auth::isStaff()) {
    redirect('rule/view', __('No Permission'), 'info');
}

if ($id < 1) {
    redirect('rule/view', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Delete + log
// ------------------------------------------------------------------
DB::run('DELETE FROM rules WHERE id = ?', [$id]);
LogsHelper::write('Rule #' . $id . ' deleted by ' . $currentUser->username);

redirect('rule/view', __('Success'), 'success');