<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Mass e-mail form (staff only).
 *
 * Select one or more user groups and compose a message.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Load groups for the checkbox list
// ------------------------------------------------------------------
$groups = DB::run(
    'SELECT g.group_id, g.level, g.Color, g.staff_page, g.staff_public,
            g.staff_sort, g.maxslots,
            p.permission_id, p.permission_name, p.control_panel
     FROM `groups` g
     LEFT JOIN permissions p ON g.group_id = p.permission_id
     ORDER BY g.staff_sort ASC, g.group_id ASC'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Mass Email'));
block_begin(__('Mass Email'));
theme_admin_panel();
render_flash();
?>

<!-- === Mass email form === -->
<div class="border-box rounded p-3">
    <form name="Form" method="post" action="<?= e(url('email/submit')) ?>">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="subject"><?= e(__('Subject')) ?></label>
            <input
                type="text"
                class="form-control fullwidth"
                name="subject"
                id="subject"
                placeholder="<?= e(__('Subject')) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label><?= e(__('Groups')) ?></label>
            <?php foreach ($groups as $row) : ?>
                <label>
                    <input
                        type="checkbox"
                        name="groups[]"
                        value="<?= (int) ($row['group_id'] ?? 0) ?>"
                    >
                    <?= e((string) ($row['level'] ?? '')) ?>
                </label>
            <?php endforeach; ?>
        </div>

        <?php textbbcode('Form', 'body'); ?>

        <div class="text-center">
            <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
        </div>
    </form>
</div>
<!-- === /Mass email form === -->

<?php
block_end();
theme_admin_footer();