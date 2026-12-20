<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Edit an existing torrent request (owner or staff).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('request/view', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$id       = input_int('id', 0);
$cat      = input_int('cat', 0);
$request  = trim(input_string('request'));
$descr    = trim(input_string('descr'));
$filled   = trim(input_string('filled'));
$filledby = input_int('filledby', 0);

if ($id < 1 || $request === '') {
    redirect('request/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Load + ownership check
// ------------------------------------------------------------------
$row = DB::run(
    'SELECT userid FROM requests WHERE id = ?',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    redirect('request/view', __('Nothing Found'), 'info');
}

if (!Auth::isStaff() && Auth::id() !== (int) $row['userid']) {
    redirect('request/view', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Update
// ------------------------------------------------------------------
DB::run(
    'UPDATE requests SET cat = ?, request = ?, descr = ?, filled = ?, filledby = ? WHERE id = ?',
    [$cat, $request, $descr, $filled, $filledby, $id]
);

redirect('request/view', __('Update Complete'), 'success');