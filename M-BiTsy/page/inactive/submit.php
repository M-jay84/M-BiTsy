<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Process inactive-user bulk actions (staff only).
 *
 * Actions:
 *  - deluser  → delete selected accounts
 *  - disable  → disable + append modcomment
 *  - mail     → send inactivity e-mail
 *
 * Form field: users[] (checkbox list from inactive/view)
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\TTMail;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('inactive/view', __('Nothing Selected'), 'info');
}

$user   = Auth::user();
$action = input_string('action');
$cday   = input_int('cday', 30);

if ($cday < 1) {
    $cday = 30;
}

// ------------------------------------------------------------------
// Collect selected user IDs (form uses users[])
// ------------------------------------------------------------------
$raw = $_POST['users'] ?? [];

if (!is_array($raw) || $raw === []) {
    redirect('inactive/view/' . $cday, __('Nothing Selected'), 'info');
}

$idList = array_values(array_filter(array_map('intval', $raw)));

if ($idList === []) {
    redirect('inactive/view/' . $cday, __('Nothing Selected'), 'info');
}

$placeholders = implode(',', array_fill(0, count($idList), '?'));

// ------------------------------------------------------------------
// Delete
// ------------------------------------------------------------------
if ($action === 'deluser') {
    DB::run(
        "DELETE FROM users WHERE id IN ($placeholders)",
        $idList
    );

    redirect('inactive/view/' . $cday, __('Success'), 'success');
}

// ------------------------------------------------------------------
// Disable
// ------------------------------------------------------------------
if ($action === 'disable') {
    $rows = DB::run(
        "SELECT id, modcomment FROM users WHERE id IN ($placeholders) ORDER BY id DESC",
        $idList
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $arr) {
        $mod = date('Y-m-d')
             . ' - Disabled for inactivity by ' . ($user->username ?? $user->name ?? '')
             . "\n"
             . ($arr['modcomment'] ?? '');

        DB::run(
            'UPDATE users SET modcomment = ?, enabled = ? WHERE id = ?',
            [$mod, 'no', (int) $arr['id']]
        );
    }

    redirect('inactive/view/' . $cday, __('Update Complete'), 'success');
}

// ------------------------------------------------------------------
// Send inactivity e-mail
// ------------------------------------------------------------------
if ($action === 'mail') {
    $sitename = CONFIG['SITENAME'] ?? '';
    $sent     = false;

    $rows = DB::run(
        "SELECT id, email, username, added, last_access
         FROM users
         WHERE id IN ($placeholders)
         ORDER BY last_access DESC",
        $idList
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $arr) {
        $sent = (new TTMail())->sendTemplate(
            (string) $arr['email'],
            sprintf(__('Inactive Account Subject'), $sitename),
            'inactive',
            [
                'username'    => (string) $arr['username'],
                'added'       => (string) ($arr['added'] ?? ''),
                'last_access' => (string) ($arr['last_access'] ?? ''),
            ]
        );
    }

    redirect(
        'inactive/view/' . $cday,
        $sent ? __('Messages Sent') : __('Action Failed'),
        $sent ? 'success' : 'info'
    );
}

redirect('inactive/view/' . $cday, __('Action Failed'), 'info');