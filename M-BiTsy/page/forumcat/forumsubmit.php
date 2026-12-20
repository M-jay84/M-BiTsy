<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update a forum (staff only).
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
$id            = input_int('id', 0);
$name          = input_string('name');
$sort          = input_int('sort', 0);
$description   = input_string('description');
$category      = input_int('new_forum_cat', 0);
$sub           = input_int('sub', 0);
$minclassread  = input_int('minclassread', 1);
$minclasswrite = input_int('minclasswrite', 1);
$guestRead     = input_string('guest_read', 'yes');

if ($name === '' || $category < 1) {
    redirect('forumcat/admin', __('Missing Form Data'), 'info');
}

// Restrict guest_read to yes/no
$guestRead = ($guestRead === 'no') ? 'no' : 'yes';

// ------------------------------------------------------------------
// Insert or update
// ------------------------------------------------------------------
if ($id < 1) {
    DB::run(
        'INSERT INTO forum_forums
            (name, description, sort, category, sub, minclassread, minclasswrite, guest_read)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $name,
            $description,
            $sort,
            $category,
            $sub,
            $minclassread,
            $minclasswrite,
            $guestRead,
        ]
    );

    redirect('forumcat/admin', __('Success'), 'success');
}

DB::run(
    'UPDATE forum_forums SET
        name          = ?,
        description   = ?,
        sort          = ?,
        category      = ?,
        sub           = ?,
        minclassread  = ?,
        minclasswrite = ?,
        guest_read    = ?
     WHERE id = ?',
    [
        $name,
        $description,
        $sort,
        $category,
        $sub,
        $minclassread,
        $minclasswrite,
        $guestRead,
        $id,
    ]
);

redirect('forumcat/admin', __('Update Complete'), 'success');