<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff list of currently warned users.
 *
 * Route: /warning/admin
 * Supports bulk clear via warning/adminsubmit
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// Count users with any active warning
$count = (int) DB::run(
    "SELECT COUNT(DISTINCT userid) FROM warnings WHERE active = 'yes'"
)->fetchColumn();

[$pager, $limit] = pagination(25, $count, URLROOT . '/warning/admin?');

$users = DB::run(
    "SELECT 
        u.id,
        u.username,
        u.class,
        u.added,
        u.last_access,
        u.warned,
        u.ratiowarned,
        u.enabled,
        (SELECT COUNT(*) FROM warnings w WHERE w.userid = u.id AND w.active = 'yes') AS warn_count
     FROM users u
     WHERE u.id IN (SELECT userid FROM warnings WHERE active = 'yes')
     ORDER BY u.last_access DESC
     $limit"
)->fetchAll(PDO::FETCH_ASSOC);

theme_admin_header(__('Warnings'));
block_begin(__('Active Warnings'));
theme_admin_panel();
render_flash();
?>

<!-- === Summary === -->
<p class="text-center">
    <?= e(sprintf(__('%d users currently have active warnings'), $count)) ?>
</p><br>
<!-- === /Summary === -->

<?php if ($count === 0) : ?>
    <p class="text-center text-muted"><?= e(__('No active warnings found')) ?></p>
<?php else : ?>

<!-- === Bulk clear form === -->
<form method="post" action="<?= e(url('warning/adminsubmit')) ?>" id="deleteall">
    <?= csrf_field() ?>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Name')) ?></th>
                    <th><?= e(__('Class')) ?></th>
                    <th><?= e(__('Joined')) ?></th>
                    <th><?= e(__('Last Access')) ?></th>
                    <th><?= e(__('Active Warnings')) ?></th>
                    <th><?= e(__('Status')) ?></th>
                    <th>
                        <input type="checkbox" onclick="checkAll(this.form.id)">
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $row) : ?>
                <tr>
                    <td>
                        <a href="<?= e(url('warning/view/' . (int) $row['id'])) ?>">
                            <?= coloredname((int) $row['id']) ?>
                        </a>
                    </td>
                    <td><?= e(get_user_class_name((int) ($row['class'] ?? 0))) ?></td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?></td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($row['last_access'] ?? '')))) ?></td>
                    <td>
                        <a href="<?= e(url('warning/view/' . (int) $row['id'])) ?>">
                            <strong><?= number_format((int) ($row['warn_count'] ?? 0)) ?></strong>
                        </a>
                    </td>
                    <td>
                        <?php if (($row['ratiowarned'] ?? '') === 'yes') : ?>
                            <span class="text-warning">Ratio</span>
                        <?php endif; ?>

                        <?php if (($row['enabled'] ?? '') !== 'yes') : ?>
                            <span class="text-danger">Disabled</span>
                        <?php elseif (($row['warned'] ?? '') === 'yes') : ?>
                            <span class="text-danger">Warned</span>
                        <?php else : ?>
                            <span class="text-success">OK</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <input type="checkbox" name="ids[]" value="<?= (int) $row['id'] ?>">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="text-center mt-3">
        <button type="submit" class="ttbtn" onclick="return confirm('<?= e(__('Clear all active warnings for selected users?')) ?>')">
            <?= e(__('Clear Selected Warnings')) ?>
        </button>
    </div>
</form>
<!-- === /Bulk clear form === -->

<?= $pager ?>

<?php endif; ?>

<?php
block_end();
theme_admin_footer();