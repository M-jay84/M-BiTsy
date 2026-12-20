<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update a news item (staff only).
 *
 * id < 1  → INSERT
 * id >= 1 → UPDATE
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post()) {
    redirect('news/view', __('Invalid Request'), 'info');
}

csrf_verify() || redirect('news/view', __('Invalid Request'), 'info');

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$body  = input_string('body');
$title = input_string('title');
$id    = input_int('id', 0);
$uid   = (int) (Auth::id() ?? 0);

if ($body === '' || $title === '') {
    redirect('news/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Insert or update
// ------------------------------------------------------------------
if ($id < 1) {
    DB::run(
        'INSERT INTO news (userid, added, body, title) VALUES (?, ?, ?, ?)',
        [$uid, date('Y-m-d H:i:s'), $body, $title]
    );
} else {
    DB::run(
        'UPDATE news SET body = ?, title = ? WHERE id = ?',
        [$body, $title, $id]
    );
}

redirect('news/view', __('Action Complete'), 'success');