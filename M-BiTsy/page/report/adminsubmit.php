<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff bulk actions on reports: mark complete or delete.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('report/admin', __('Action Failed'), 'info');
}

// ------------------------------------------------------------------
// Mark selected reports as complete
// ------------------------------------------------------------------
if (post('mark')) {
    $userid = (int) Auth::id();
    $idList = input_multi_ids('ids');

    if ($idList === '') {
        redirect('report/admin', __('Nothing Selected'), 'info');
    }

    DB::run(
        "UPDATE reports
         SET complete = ?, dealtwith = ?, dealtby = ?
         WHERE id IN ($idList)",
        ['1', '1', $userid]
    );

    redirect('report/admin', __('Action Complete'), 'success');
}

// ------------------------------------------------------------------
// Delete completed reports
// ------------------------------------------------------------------
if (post('delete')) {
    $idList = input_multi_ids('ids');

    if ($idList === '') {
        redirect('report/admin', __('Nothing Selected'), 'info');
    }

    // Only delete reports that are already marked complete
    DB::run(
        "DELETE FROM reports WHERE complete = ? AND id IN ($idList)",
        ['1']
    );

    redirect('report/admin', __('Success'), 'success');
}

redirect('report/admin', __('Action Failed'), 'info');