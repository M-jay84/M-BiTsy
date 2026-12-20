<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update a site rule (staff only).
 *
 * id < 1  → INSERT
 * id >= 1 → UPDATE
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (!Auth::isStaff()) {
    redirect('rule/view', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('rule/view', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$id     = input_int('id', 0);
$title  = trim(input_string('title'));
$text   = trim(input_string('text'));
$public = input_string('public') === 'yes' ? 'yes' : 'no';
$class  = input_int('classs', 0);

if ($title === '' || $text === '') {
    redirect('rule/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Insert or update
// ------------------------------------------------------------------
if ($id < 1) {
    DB::run(
        'INSERT INTO rules (title, text, public, class) VALUES (?, ?, ?, ?)',
        [$title, $text, $public, $class]
    );
    LogsHelper::write('Rule added by ' . $currentUser->username);
} else {
    DB::run(
        'UPDATE rules SET title = ?, text = ?, public = ?, class = ? WHERE id = ?',
        [$title, $text, $public, $class, $id]
    );
    LogsHelper::write('Rule #' . $id . ' edited by ' . $currentUser->username);
}

redirect('rule/view', __('Success'), 'success');