<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update a category (staff only).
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
    redirect('categorie/view', __('Invalid Request'), 'info');
}

csrf_verify() || redirect('categorie/view', __('Invalid Request'), 'info');

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$parentCat = input_string('parent_cat');
$name      = input_string('name');
$sortIndex = input_string('sort_index');
$image     = input_string('image');
$id        = input_int('id', 0);

if ($parentCat === '' || $name === '') {
    redirect('categorie/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Insert new category
// ------------------------------------------------------------------
if ($id < 1) {
    $ok = DB::run(
        'INSERT INTO categories (name, parent_cat, sort_index, image)
         VALUES (?, ?, ?, ?)',
        [$name, $parentCat, $sortIndex, $image]
    );

    if ($ok) {
        redirect('categorie/view', __('Success'), 'success');
    }

    redirect('categorie/view', __('Action Failed'), 'info');
}

// ------------------------------------------------------------------
// Update existing category
// ------------------------------------------------------------------
DB::run(
    'UPDATE categories
     SET parent_cat = ?, name = ?, sort_index = ?, image = ?
     WHERE id = ?',
    [$parentCat, $name, $sortIndex, $image, $id]
);

redirect('categorie/view', __('Success'), 'success');