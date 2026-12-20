<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a user group (staff only).
 *
 * Two-step confirmation:
 *  1. /group/delete/{id}
 *  2. /group/delete/{id}/1
 *
 * Refuses to delete a group that still has members.
 * Does NOT delete the linked permission set.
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
        <p><?= e(__('Are You Sure Delete Group')) ?></p>
        <a class="ttbtn" href="<?= e(url("group/delete/{$id}/1")) ?>"><?= e(__('Yes Delete')) ?></a>
        <a class="ttbtn" href="<?= e(url('group/view')) ?>"><?= e(__('Cancel')) ?></a>
    </div>
    <!-- === /Delete confirmation === -->

    <?php
    block_end();
    theme_admin_footer();
    return;
}

// ------------------------------------------------------------------
// Safety check – refuse if users still belong to this group
// ------------------------------------------------------------------
$inUse = (int) DB::run(
    'SELECT COUNT(*) FROM users WHERE class = ?',
    [$id]
)->fetchColumn();

if ($inUse > 0) {
    redirect(
        'group/view',
        sprintf(__('Cannot Delete Group In Use'), $inUse),
        'info'
    );
}

// ------------------------------------------------------------------
// Delete the group (permission set is left intact)
// ------------------------------------------------------------------
DB::run('DELETE FROM groups WHERE group_id = ?', [$id]);

redirect('group/view', __('Delete Complete'), 'success');