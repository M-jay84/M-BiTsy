<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update an FAQ item (staff only).
 *
 * id < 1  → INSERT under the given section (categ)
 * id >= 1 → UPDATE existing item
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
$id     = input_int('id', 0);
$categ  = input_int('categ', 0);
$title  = trim(input_string('title'));
$answer = trim(input_string('answer'));
$flag   = input_int('flag', 1);
$flag   = in_array($flag, [0, 1, 2, 3], true) ? $flag : 1;

if ($title === '' || $answer === '') {
    redirect('faq/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// New item
// ------------------------------------------------------------------
if ($id < 1) {
    if ($categ < 1) {
        redirect('faq/view', __('Missing ID'), 'info');
    }

    // Ensure the parent section exists
    $sectionExists = (int) DB::run(
        "SELECT COUNT(*) FROM faq WHERE id = ? AND type = 'categ'",
        [$categ]
    )->fetchColumn();

    if ($sectionExists < 1) {
        redirect('faq/view', __('Nothing Found'), 'info');
    }

    // Place the new item at the end of its section
    $order = (int) DB::run(
        "SELECT COALESCE(MAX(`order`), 0) FROM faq WHERE type = 'item' AND categ = ?",
        [$categ]
    )->fetchColumn() + 1;

    DB::run(
        "INSERT INTO faq (type, question, answer, flag, categ, `order`)
         VALUES ('item', ?, ?, ?, ?, ?)",
        [$title, $answer, $flag, $categ, $order]
    );

    redirect('faq/view', __('Success'), 'success');
}

// ------------------------------------------------------------------
// Edit existing item
// ------------------------------------------------------------------
DB::run(
    "UPDATE faq
     SET question = ?, answer = ?, flag = ?
     WHERE id = ? AND type = 'item'",
    [$title, $answer, $flag, $id]
);

redirect('faq/view', __('Update Complete'), 'success');