<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bulk-delete messages from the staff spy (class > 6).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Access check (class > 6)
// ------------------------------------------------------------------
if (!Auth::check() || (int) ($currentUser->class ?? 0) <= 6) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('message/admin', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Collect IDs and delete
// ------------------------------------------------------------------
$idList = input_multi_ids('ids');

if ($idList === '') {
    redirect('message/admin', __('Nothing Selected'), 'info');
}

DB::run("DELETE FROM messages WHERE id IN ($idList)");

redirect('message/admin', __('Delete Complete'), 'success');