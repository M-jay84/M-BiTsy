<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a permission set (staff only).
 *
 * Route: /permissions/delete/{id}/{confirm?}
 *
 * - Never allows deleting the Standard set (id 1).
 * - Reassigns groups using this set to Standard before delete.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

$id      = (int) router_param(0, 0);
$confirm = (string) router_param(1, '');

// ------------------------------------------------------------------
// Basic validation
// ------------------------------------------------------------------
if ($id < 1) {
    redirect('group/view', __('Invalid ID'), 'info');
}

// Never delete the Standard permission set
if ($id === 1) {
    redirect('group/view', __('Cannot Delete Standard'), 'info');
}

// ------------------------------------------------------------------
// Confirmation step
// ------------------------------------------------------------------
if ($confirm !== '1') {
    theme_admin_header(__('Groups'));
    block_begin(__('Groups'));
    theme_admin_panel();
    ?>

    <!-- === Delete confirmation === -->
    <div class="p-4 text-center">
        <p>
            <?= e(__('Confirm Delete Permission')) ?>
        </p>
        <a class="ttbtn" href="<?= e(url("permissions/delete/{$id}/1")) ?>"><?= e(__('Yes Delete')) ?></a>
        <a class="ttbtn" href="<?= e(url('group/view')) ?>"><?= e(__('Cancel')) ?></a>
    </div>
    <!-- === /Delete confirmation === -->

    <?php
    block_end();
    theme_admin_footer();
    return;
}

// ------------------------------------------------------------------
// Reassign groups using this set → Standard (1), then delete
// ------------------------------------------------------------------
DB::run(
    'UPDATE groups SET permission_id = 1 WHERE permission_id = ?',
    [$id]
);

DB::run(
    'DELETE FROM permissions WHERE permission_id = ?',
    [$id]
);

redirect('group/view', __('Delete Complete'), 'success');