<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Activates a pending account via the confirmation link sent by e-mail.
 *
 * Route parameters: /authorise/confirm/{id}/{secret}
 */

use Backend\Libs\DB;

// ------------------------------------------------------------------
// Route params
// ------------------------------------------------------------------
$id     = (int) router_param(0, 0);
$secret = (string) router_param(1, '');

if ($id < 1 || strlen($secret) < 10) {
    redirect('authorise/login', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Load the pending account
// ------------------------------------------------------------------
$row = DB::run(
    'SELECT password, secret, status FROM users WHERE id = ?',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    $days = (int) ((CONFIG['SIGNUPTIMEOUT'] ?? 0) / 86400);
    redirect(
        'authorise/login',
        sprintf(__('Confirm Expire'), $days),
        'info'
    );
}

if (($row['status'] ?? '') !== 'pending') {
    redirect('authorise/login', __('Account Activated'), 'info');
}

// Timing-safe comparison of the secret
if (!hash_equals((string) $row['secret'], $secret)) {
    redirect('authorise/login', __('Signup Activate Link'), 'info');
}

// ------------------------------------------------------------------
// Activate the account and rotate the secret
// ------------------------------------------------------------------
$newSecret = mksecret();

DB::run(
    'UPDATE users
     SET secret = ?, status = ?
     WHERE id = ? AND secret = ? AND status = ?',
    [$newSecret, 'confirmed', $id, $row['secret'], 'pending']
);

redirect('authorise/login', __('Account Activated'), 'success');