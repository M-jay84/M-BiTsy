<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update an FAQ section (staff only).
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
    redirect('faq/view', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$id    = input_int('id', 0);
$title = trim(input_string('title'));
$flag  = input_int('flag', 1);
$flag  = in_array($flag, [0, 1], true) ? $flag : 1;

if ($title === '') {
    redirect('faq/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// New section
// ------------------------------------------------------------------
if ($id < 1) {
    // Place the new section at the end
    $order = (int) DB::run(
        "SELECT COALESCE(MAX(`order`), 0) FROM faq WHERE type = 'categ'"
    )->fetchColumn() + 1;

    DB::run(
        "INSERT INTO faq (type, question, answer, flag, `order`, categ)
         VALUES ('categ', ?, '', ?, ?, 0)",
        [$title, $flag, $order]
    );

    redirect('faq/view', __('Success'), 'success');
}

// ------------------------------------------------------------------
// Edit existing section
// ------------------------------------------------------------------
DB::run(
    "UPDATE faq
     SET question = ?, flag = ?
     WHERE id = ? AND type = 'categ'",
    [$title, $flag, $id]
);

redirect('faq/view', __('Update Complete'), 'success');