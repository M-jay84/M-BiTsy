<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update a forum category (staff only).
 *
 * id < 1  → INSERT
 * id >= 1 → UPDATE
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('forumcat/admin', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$name = input_string('name');
$sort = input_int('sort', 0);
$id   = input_int('id', 0);

if ($name === '') {
    redirect('forumcat/admin', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Insert or update
// ------------------------------------------------------------------
if ($id < 1) {
    DB::run(
        'INSERT INTO forumcats (name, sort) VALUES (?, ?)',
        [$name, $sort]
    );

    redirect('forumcat/admin', __('Success'), 'success');
}

DB::run(
    'UPDATE forumcats SET sort = ?, name = ? WHERE id = ?',
    [$sort, $name, $id]
);

redirect('forumcat/admin', __('Update Complete'), 'success');