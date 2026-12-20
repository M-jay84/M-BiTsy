<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update a bonus option (staff only).
 *
 * id < 1  → INSERT
 * id >= 1 → UPDATE
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::check() || !Auth::isStaff()) {
    redirect('bonus/view', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('bonus/view', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$id    = input_int('id', 0);
$title = input_string('title');
$descr = input_string('descr');
$cost  = input_int('cost', -1);
$value = input_string('value');
$type  = input_string('type');

if ($title === '' || $descr === '' || $type === '' || $cost < 0) {
    redirect('bonus/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Insert or update
// ------------------------------------------------------------------
if ($id < 1) {
    DB::run(
        'INSERT INTO bonus (title, descr, cost, value, type) VALUES (?, ?, ?, ?, ?)',
        [$title, $descr, $cost, $value, $type]
    );
} else {
    DB::run(
        'UPDATE bonus SET title = ?, descr = ?, cost = ?, value = ?, type = ? WHERE id = ?',
        [$title, $descr, $cost, $value, $type, $id]
    );
}

redirect('bonus/view', __('Success'), 'success');