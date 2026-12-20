<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bulk-delete theme entries (staff only).
 *
 * Users still assigned to a deleted theme are reset to DEFAULTTHEME.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('stylesheet/admin', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Collect and sanitise selected IDs
// ------------------------------------------------------------------
$raw = input_multi_ids('ids');

if ($raw === '') {
    redirect('stylesheet/admin', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Delete the selected theme entries
// ------------------------------------------------------------------
DB::run(
    "DELETE FROM stylesheets WHERE id IN ($raw)"
);

// ------------------------------------------------------------------
// Reset any users still pointing at a now-missing theme
// ------------------------------------------------------------------
$default = (string) (CONFIG['DEFAULTTHEME'] ?? 'default');

DB::run(
    "UPDATE users SET stylesheet = ?
     WHERE stylesheet NOT IN (SELECT uri FROM stylesheets)",
    [$default]
);

redirect('stylesheet/admin', __('Delete Complete'), 'success');