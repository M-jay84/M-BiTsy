<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Add a new theme entry (staff only).
 *
 * Validates the folder name as a safe path segment and prevents duplicates.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('stylesheet/admin', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$name = trim(input_string('name'));
$uri  = trim(input_string('uri'));

if ($name === '' || $uri === '') {
    redirect('stylesheet/admin', __('Missing Form Data'), 'info');
}

// Safe folder segment only (no path traversal)
if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $uri)) {
    redirect('stylesheet/admin', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Reject duplicates
// ------------------------------------------------------------------
$exists = (int) DB::run(
    'SELECT COUNT(*) FROM stylesheets WHERE uri = ? OR name = ?',
    [$uri, $name]
)->fetchColumn();

if ($exists > 0) {
    redirect('stylesheet/admin', __('Already There'), 'info');
}

// ------------------------------------------------------------------
// Insert
// ------------------------------------------------------------------
DB::run(
    'INSERT INTO stylesheets (name, uri) VALUES (?, ?)',
    [$name, $uri]
);

redirect('stylesheet/admin', __('Success'), 'success');