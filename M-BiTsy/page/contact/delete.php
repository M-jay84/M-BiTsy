<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bulk-delete staff messages (staff only).
 *
 * Expects POST with CSRF token and ids[].
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('contact/admin', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Collect selected IDs
// ------------------------------------------------------------------
$ids = (string) input_multi_ids('ids');

if ($ids === '') {
    redirect('contact/admin', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Delete selected staff messages
// ------------------------------------------------------------------
DB::run(
    "DELETE FROM staffmessages WHERE id IN ($ids)"
);

redirect('contact/admin', __('Delete Complete'), 'success');