<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Exchange seedbonus points for a selected option.
 *
 * Deducts cost first (with balance check), then applies the reward
 * based on the option type (invite, traffic, HnR, VIP, other).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('bonus/view', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Load selected bonus option
// ------------------------------------------------------------------
$currentUser = Auth::user();
$id          = input_int('id', 0);

if ($id < 1) {
    redirect('bonus/view', __('Missing ID'), 'info');
}

$row = DB::run(
    'SELECT * FROM bonus WHERE id = ?',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

$cost = (float) ($row['cost'] ?? 0);

if (!$row || (float) ($currentUser->seedbonus ?? 0) < $cost) {
    redirect('bonus/view', __('No Bonus'), 'info');
}

$uid = (int) ($currentUser->id ?? 0);

// ------------------------------------------------------------------
// Deduct points only if the user still has enough (race-safe)
// ------------------------------------------------------------------
DB::run(
    'UPDATE users SET seedbonus = seedbonus - ? WHERE id = ? AND seedbonus >= ?',
    [$cost, $uid, $cost]
);

// ------------------------------------------------------------------
// Apply reward based on type
// ------------------------------------------------------------------
$value = $row['value'] ?? 0;

switch ($row['type'] ?? '') {
    case 'invite':
        DB::run(
            'UPDATE users SET invites = invites + ? WHERE id = ?',
            [(int) $value, $uid]
        );
        break;

    case 'traffic':
        DB::run(
            'UPDATE users SET uploaded = uploaded + ? WHERE id = ?',
            [(int) $value, $uid]
        );
        break;

    case 'VIP':
        $now = time() ?? time();

        if (!empty($current_user->vipuntil)) {
            // Extend existing VIP by 30 days from current vipuntil
            $vipuntil = date('Y-m-d H:i:s', strtotime($current_user->vipuntil) + (30 * 86400));
        } else {
            // New VIP starts from now
            $vipuntil = date('Y-m-d H:i:s', $now + (30 * 86400));
        }

        DB::run(
            'UPDATE users
             SET vip = 1, vipuntil = ?
             WHERE id = ?',
            [$vipuntil, Auth::id()]
        );

        break;
}

redirect('bonus/view', __('Success'), 'success');