<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Remove a banned BitTorrent client (staff only).
 *
 * Route: /client/delete/{id}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Route param + validation
// ------------------------------------------------------------------
$id = (int) router_param(0, 0);

if ($id < 1) {
    redirect('client/view/client', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Delete the client rule
// ------------------------------------------------------------------
DB::run('DELETE FROM clients WHERE agent_id = ?', [$id]);

redirect('client/view/client', __('Success'), 'success');