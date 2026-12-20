<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Clear one HnR using seedbonus or upload credit.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\CleanupHelper;
use Backend\Libs\Helpers\LogsHelper;
use Backend\Libs\Helpers\SnatchedHelper;

$user = Auth::user();

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('snatch/trade', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Target torrent
// ------------------------------------------------------------------
$torId = input_int('torid', 0);
$uid   = (int) $user->id;

if ($torId < 1) {
    redirect('snatch/trade', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Load the active HnR row
// ------------------------------------------------------------------
$row = DB::run(
    "SELECT s.sid, t.size, u.seedbonus, u.uploaded
     FROM snatched s
     INNER JOIN torrents t ON t.id = s.tid
     INNER JOIN users u ON u.id = s.uid
     WHERE s.tid = ? AND s.uid = ? AND s.hnr = 'yes' AND s.done = 'no'
     LIMIT 1",
    [$torId, $uid]
)->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    redirect('snatch/trade', __('Nothing Found'), 'info');
}

$size      = (int) $row['size'];
$seedLimit = SnatchedHelper::seedLimit();
$stamp     = date('d-M-Y H:i') . ' - HnR cleared #' . $torId . "\n";

// ------------------------------------------------------------------
// Clear via bonus points
// ------------------------------------------------------------------
if (!empty($_POST['requestpoints'])) {
    $cost = SnatchedHelper::hnrBonusCost($size);

    if ((int) $row['seedbonus'] < $cost) {
        redirect('snatch/trade', __('Not Enough Bonus'), 'info');
    }

    DB::run(
        'UPDATE users
         SET seedbonus = seedbonus - ?,
             modcomment = CONCAT(?, IFNULL(modcomment, ""))
         WHERE id = ?',
        [$cost, $stamp . "via bonus (-{$cost} pts)\n", $uid]
    );

    DB::run(
        "UPDATE snatched
         SET last_time = GREATEST(last_time, ?),
             hnr = 'no',
             done = 'yes',
             hitrun = NULL,
             hitrunwarn = 'no'
         WHERE tid = ? AND uid = ?",
        [$seedLimit, $torId, $uid]
    );

    CleanupHelper::syncAfterHnrChange($uid);

    LogsHelper::write($user->username . " cleared HnR #{$torId} with {$cost} bonus");
    redirect('snatch/trade', __('Delete Complete'), 'success');
}

// ------------------------------------------------------------------
// Clear via upload credit
// ------------------------------------------------------------------
if (!empty($_POST['requestupload'])) {
    if ($size < 1 || (int) $row['uploaded'] < $size) {
        redirect('snatch/trade', __('Not Enough Upload'), 'info');
    }

    DB::run(
        'UPDATE users
         SET uploaded = uploaded - ?,
             modcomment = CONCAT(?, IFNULL(modcomment, ""))
         WHERE id = ?',
        [$size, $stamp . 'via upload (-' . mksize($size) . ")\n", $uid]
    );

    DB::run(
        "UPDATE snatched
         SET last_time = GREATEST(last_time, ?),
             hnr = 'no',
             done = 'yes',
             hitrun = NULL,
             hitrunwarn = 'no'
         WHERE tid = ? AND uid = ?",
        [$seedLimit, $torId, $uid]
    );

    CleanupHelper::syncAfterHnrChange($uid);

    LogsHelper::write($user->username . ' cleared HnR #' . $torId . ' with upload');
    redirect('snatch/trade', __('Delete Complete'), 'success');
}

// Neither action was requested
redirect('snatch/trade', __('Action Failed'), 'info');