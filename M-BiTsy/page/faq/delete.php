<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete an FAQ section or item (staff only).
 *
 * Requires a confirmation step via /faq/delete/{id}/1.
 * When a section is deleted, all of its items are also removed.
 *
 * Route: /faq/delete/{id}/{sure?}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

$id   = (int) router_param(0, 0);
$sure = (string) router_param(1, '');

// ------------------------------------------------------------------
// Basic validation
// ------------------------------------------------------------------
if ($id < 1) {
    redirect('faq/view', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Confirmation step
// ------------------------------------------------------------------
if ($sure !== '1') {
    redirect(
        'faq/view',
        __('Confirm Delete') . ' — ' . url('faq/delete/' . $id . '/1'),
        'info'
    );
}

// ------------------------------------------------------------------
// Delete the entry itself
// ------------------------------------------------------------------
DB::run('DELETE FROM faq WHERE id = ?', [$id]);

// If it was a section, also remove its items
DB::run('DELETE FROM faq WHERE categ = ?', [$id]);

redirect('faq/view', __('Delete Complete'), 'success');