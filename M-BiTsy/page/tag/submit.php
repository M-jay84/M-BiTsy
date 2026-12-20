<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update a tag (staff only).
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
    redirect('tag/admin', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$id     = input_int('id', 0);
$name   = trim(input_string('name'));
$colour = input_string('colour', '#666666');
$type   = input_string('type', 'torrent');

if ($name === '' || strlen($name) < 2) {
    redirect('tag/admin', __('Missing Form Data'), 'info');
}

// Basic colour validation (hex only)
if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $colour)) {
    $colour = '#666666';
}

// ------------------------------------------------------------------
// Insert or update
// ------------------------------------------------------------------
if ($id < 1) {
    // New tag – reject duplicate names
    $exists = DB::run(
        'SELECT id FROM tags WHERE name = ?',
        [$name]
    )->fetchColumn();

    if ($exists) {
        redirect('tag/admin', 'Tag name already exists', 'info');
    }

    DB::run(
        'INSERT INTO tags (name, colour, type) VALUES (?, ?, ?)',
        [$name, $colour, $type]
    );
} else {
    // Existing tag
    DB::run(
        'UPDATE tags SET name = ?, colour = ?, type = ? WHERE id = ?',
        [$name, $colour, $type, $id]
    );
}

redirect('tag/admin', __('Success'), 'success');