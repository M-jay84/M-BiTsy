<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Confirm an e-mail address change via the link sent to the new address.
 *
 * Route: /profilechange/confirmemail/{id}/{secret}/{encodedEmail}
 */

use Backend\Libs\DB;

$id     = (int) router_param(0, 0);
$secret = (string) router_param(1, '');
$email  = rawurldecode((string) router_param(2, ''));

// ------------------------------------------------------------------
// Basic validation
// ------------------------------------------------------------------
if ($id < 1 || $secret === '' || $email === '') {
    redirect('home', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Verify the editsecret matches an enabled, confirmed account
// ------------------------------------------------------------------
$editsecret = DB::run(
    'SELECT editsecret
     FROM users
     WHERE enabled = ?
       AND status = ?
       AND id = ?
       AND editsecret = ?',
    ['yes', 'confirmed', $id, $secret]
)->fetchColumn();

if (!$editsecret || !hash_equals((string) $editsecret, $secret)) {
    redirect('home', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Apply the new email and clear the temporary secret
// ------------------------------------------------------------------
DB::run(
    'UPDATE users SET editsecret = ?, email = ? WHERE id = ? AND editsecret = ?',
    ['', $email, $id, $editsecret]
);

redirect('home', __('Success'), 'success');