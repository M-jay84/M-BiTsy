<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Update the current user’s theme and language preferences.
 *
 * Only allows stylesheet values that exist in the stylesheets table.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$stylesheet = trim(input_string('stylesheet'));
$language   = trim(input_string('language'));

// ------------------------------------------------------------------
// Guests: store preference in session only
// ------------------------------------------------------------------
if (!Auth::check()) {
    $_SESSION['stylesheet'] = $stylesheet;
    $_SESSION['language']   = $language;
    redirect('authorise/login', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('home', __('Invalid Request'), 'info');
}

if ($stylesheet === '' || $language === '') {
    redirect('home', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Only allow known theme folders from the database
// ------------------------------------------------------------------
$ok = (int) DB::run(
    'SELECT COUNT(*) FROM stylesheets WHERE uri = ?',
    [$stylesheet]
)->fetchColumn();

if ($ok < 1) {
    redirect('home', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Persist for the logged-in user
// ------------------------------------------------------------------
DB::run(
    'UPDATE users SET stylesheet = ?, language = ? WHERE id = ?',
    [$stylesheet, $language, Auth::id()]
);

redirect('home', __('Success'), 'success');