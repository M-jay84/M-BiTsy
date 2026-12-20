<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Clear the shoutbox (staff only).
 *
 * Route: /task/clearshout/{sure?}
 *
 * Shows a confirmation page unless the URL ends with /sure.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

$sure = (string) router_param(0, '');

// ------------------------------------------------------------------
// Confirmation step
// ------------------------------------------------------------------
if ($sure !== 'sure') {
    theme_admin_header(__('Clear Shoutbox'));
    block_begin(__('Clear Shoutbox'));
    theme_admin_panel();
    ?>

    <!-- === Confirmation prompt === -->
    <div class="p-4 text-center">
        <p class="mb-4"><?= e(__('Confirm Clear Shout')) ?></p>

        <a href="<?= e(url('task/clearshout/sure')) ?>" class="ttbtn ttbtn-danger">
            <?= e(__('Yes Clear It')) ?>
        </a>
        <a href="<?= e(url('admin/admincp')) ?>" class="ttbtn">
            <?= e(__('Cancel')) ?>
        </a>
    </div>
    <!-- === /Confirmation prompt === -->

    <?php
    block_end();
    theme_admin_footer();
    return;
}

// ------------------------------------------------------------------
// Confirmed: clear shoutbox
// ------------------------------------------------------------------
$user = Auth::user();

DB::run('TRUNCATE TABLE shoutbox');

LogsHelper::write('Shoutbox cleared by ' . ($user->username ?? 'staff'));

// Leave a system message so users know it was intentionally cleared
DB::run(
    'INSERT INTO shoutbox (userid, date, user, message) VALUES (?, ?, ?, ?)',
    [0, date('Y-m-d H:i:s'), 'System', __('Shoutbox Cleared Message')]
);

redirect('admin/admincp', __('Shoutbox Cleared'), 'success');