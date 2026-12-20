<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a news item (staff only).
 *
 * Route: /news/delete/{id}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

$id = (int) router_param(0, 0);

if ($id < 1) {
    redirect('news/view', __('Missing ID'), 'info');
}

// Delete by news id
DB::run('DELETE FROM news WHERE id = ?', [$id]);

redirect('news/view', __('Delete Complete'), 'success');