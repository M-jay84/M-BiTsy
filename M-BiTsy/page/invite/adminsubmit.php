<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bulk-delete invited users (staff only).
 *
 * type=pending  → restore invite to inviter, then delete
 * type=confirmed → delete selected confirmed invited accounts
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('invite/admin', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Resolve type and collect IDs
// ------------------------------------------------------------------
$type = input_string('type', 'confirmed');

if (!in_array($type, ['confirmed', 'pending'], true)) {
    $type = 'confirmed';
}

$redirect = $type === 'pending' ? 'invite/pending' : 'invite/admin';

$ids = (string) input_multi_ids('users');

if ($ids === '') {
    redirect($redirect, __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Load matching invited users
// ------------------------------------------------------------------
$status       = $type === 'pending' ? 'pending' : 'confirmed';

$users = DB::run(
    "SELECT id, invited_by, status
     FROM users
     WHERE id IN ($ids)
       AND invited_by > 0
       AND status = ?",
    [$status]
)->fetchAll(PDO::FETCH_ASSOC);

if ($users === []) {
    redirect($redirect, __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Process each selected user
// ------------------------------------------------------------------
foreach ($users as $row) {
    $userId    = (int) $row['id'];
    $inviterId = (int) $row['invited_by'];

    // Pending invites: give the invite back to the inviter
    if ($type === 'pending' && $inviterId > 0) {
        $inviter = DB::run(
            'SELECT invites, invitees FROM users WHERE id = ?',
            [$inviterId]
        )->fetch(PDO::FETCH_ASSOC);

        if ($inviter) {
            $invitees = (string) ($inviter['invitees'] ?? '');
            $parts    = preg_split('/\s+/', trim($invitees)) ?: [];
            $parts    = array_filter($parts, static fn($v) => (int) $v !== $userId);
            $newInvitees = trim(implode(' ', $parts));

            DB::run(
                'UPDATE users SET invites = invites + 1, invitees = ? WHERE id = ?',
                [$newInvitees, $inviterId]
            );
        }
    }

    DB::run('DELETE FROM users WHERE id = ?', [$userId]);
}

redirect($redirect, __('Delete Complete'), 'success');