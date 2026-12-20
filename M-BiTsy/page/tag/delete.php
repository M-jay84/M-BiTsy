<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bulk-delete tags and their torrent links (staff only).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('tag/admin', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Collect and sanitise selected IDs
// ------------------------------------------------------------------
$ids = input_multi_ids('ids');

if ($ids === '') {
    redirect('tag/admin', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Delete tags and their torrent associations
// ------------------------------------------------------------------
DB::run("DELETE FROM tags WHERE id IN ($ids)");
DB::run("DELETE FROM torrenttag WHERE tag_id IN ($ids)");

redirect('tag/admin', __('Delete Complete'), 'success');