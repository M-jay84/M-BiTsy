<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Save user-editable profile fields.
 *
 * Route: /profile/edit/{id} (POST)
 *
 * Updates member profile preferences and settings.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();
$id          = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if ($id < 1) {
    redirect('home', __('Missing ID'), 'info');
}

if (!Auth::isStaff() && (int) $currentUser->id !== $id) {
    redirect('profile/view/' . $id, __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('profile/view/' . $id, __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Validate selected language against available languages
// ------------------------------------------------------------------
$language = input_string('language');

$validLanguage = DB::run(
    'SELECT uri FROM languages WHERE uri = ? LIMIT 1',
    [$language]
)->fetchColumn();

if ($validLanguage === false) {
    $language = '';
}

// ------------------------------------------------------------------
// Preserve existing notification flags, then re-apply PM flag
// ------------------------------------------------------------------
$existingNotifs = (string) DB::run(
    'SELECT notifs FROM users WHERE id = ?',
    [$id]
)->fetchColumn();

$existingNotifs = preg_replace(
    '/\[pm\]/i',
    '',
    $existingNotifs
) ?? '';

$existingNotifs = trim($existingNotifs);

if (input_string('pmnotif') === 'yes') {
    $existingNotifs .= '[pm]';
}

// ------------------------------------------------------------------
// Build update data
// ------------------------------------------------------------------
$data = [
    'acceptpms'    => input_string('acceptpms') === 'yes' ? 'yes' : 'no',
    'privacy'      => input_string('privacy') === 'yes' ? 'strong' : 'normal',
    'notifs'       => $existingNotifs,
    'stylesheet'   => input_string('stylesheet'),
    'language'     => $language,
    'client'       => input_string('client'),
    'age'          => input_int('age', 0),
    'gender'       => input_string('gender'),
    'country'      => input_int('country', 0),
    'title'        => input_string('title'),
    'info'         => input_string('info'),
    'hideshoutbox' => input_string('hideshoutbox') === 'yes' ? 'yes' : 'no',
    'tzoffset'     => input_int('tzoffset', 0),
    'signature'    => input_string('signature'),
];

// Generate a fresh passkey when requested
if (!empty($_POST['resetpasskey'])) {
    $data['passkey'] = bin2hex(random_bytes(16));
}

// ------------------------------------------------------------------
// Single UPDATE instead of one query per column
// ------------------------------------------------------------------
$sets   = [];
$params = [];

foreach ($data as $col => $val) {
    if (!preg_match('/^[a-z0-9_]+$/i', $col)) {
        continue;
    }

    $sets[]   = "`$col` = ?";
    $params[] = $val;
}

if ($sets !== []) {
    $params[] = $id;

    DB::run(
        'UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?',
        $params
    );
}

redirect('profile/view/' . $id, __('Update Complete'), 'success');