<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bulk-clear selected HnR records (staff only).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\CleanupHelper;
use Backend\Libs\Helpers\LogsHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('snatch/admin/hnr', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Collect IDs and return mode
// ------------------------------------------------------------------
$ids = input_multi_ids('ids');
$returnMode = (string) (input_string('return_mode') ?? 'hnr');
if (!in_array($returnMode, ['hnr', 'pending'], true)) {
    $returnMode = 'hnr';
}

if ($ids === '') {
    redirect('snatch/admin/' . $returnMode, __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Who owns these rows? (needed for post-clear sync)
// ------------------------------------------------------------------
$owners = DB::run(
    "SELECT DISTINCT uid FROM snatched WHERE sid IN ($ids)"
)->fetchAll(PDO::FETCH_COLUMN);

// ------------------------------------------------------------------
// Clear the HnR flags
// ------------------------------------------------------------------
DB::run(
    "UPDATE snatched
     SET hnr = 'no',
         done = 'yes',
         hitrun = NULL,
         hitrunwarn = 'no'
     WHERE sid IN ($ids)"
);

// ------------------------------------------------------------------
// Re-sync each affected user’s warning state
// ------------------------------------------------------------------
foreach ($owners as $uid) {
    CleanupHelper::syncAfterHnrChange((int) $uid);
}

LogsHelper::write(
    (Auth::user()->username ?? 'Staff') . ' cleared HnR records: ' . $ids
);

redirect('snatch/admin/' . $returnMode, __('Success'), 'success');