<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Admin control panel landing page.
 *
 * Staff only. Administrators also see links to Configuration and PHP Settings.
 */

use Backend\Libs\Auth;

defined('RUNAPP') or exit('No direct access');

// ------------------------------------------------------------------
// Access check
// ------------------------------------------------------------------
if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

$admin = Auth::user();

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Administration') . ' - System Check');
block_begin(__('System Environment Check'));
theme_admin_panel();
render_flash();

if ($admin->level === 'Administrator') {
    ?>
    <!-- === Administrator-only links === -->
    <p class="text-center">
        <?= __('Only Administrator Access') ?><br>
        [<a href="<?= e(url('admin/settings')) ?>"><?= e(__('Configuration')) ?></a>]
        |
        [<a href="<?= e(url('admin/setup')) ?>"><?= e(__('PHP Settings')) ?></a>]
    </p>
    <!-- === /Administrator-only links === -->
    <?php
}

block_end();
theme_admin_footer();