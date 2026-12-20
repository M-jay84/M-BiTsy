<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff list of confirmed invited users.
 *
 * Supports bulk delete via invite/adminsubmit.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(*) FROM users WHERE status = 'confirmed' AND invited_by > 0"
)->fetchColumn();

[$pager, $limit] = pagination(25, $count, url('invite/admin') . '?');

// ------------------------------------------------------------------
// Fetch confirmed invited users
// ------------------------------------------------------------------
$invites = DB::run(
    "SELECT u.id, u.username, u.email, u.added, u.last_access, u.class, u.invited_by,
            i.username AS inviter_name
     FROM users u
     LEFT JOIN users i ON i.id = u.invited_by
     WHERE u.status = 'confirmed' AND u.invited_by > 0
     ORDER BY u.added DESC
     $limit"
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Invited User'));
block_begin(__('Invited User'));
theme_admin_panel();
render_flash();
?>

<!-- === Navigation === -->
<p class="text-center mb-3">
    <a href="<?= e(url('invite/pending')) ?>" class="ttbtn">
        <?= e(__('Pending Invite')) ?>
    </a>
</p>
<!-- === /Navigation === -->

<p class="text-center">
    <?= e(__('Invited User')) ?>: <b><?= number_format($count) ?></b>
</p><br>

<!-- === Invited users table + bulk delete === -->
<form method="post" action="<?= e(url('invite/adminsubmit')) ?>" id="invited">
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="confirmed">

    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    <th><?= e(__('Name')) ?></th>
                    <th><?= e(__('Email')) ?></th>
                    <th><?= e(__('Class')) ?></th>
                    <th><?= e(__('Invited')) ?></th>
                    <th><?= e(__('Last Access')) ?></th>
                    <th><?= e(__('Invited By')) ?></th>
                    <th>
                        <input type="checkbox" onclick="
                            document.querySelectorAll('#invited input[name=\'users[]\']')
                                .forEach(function (cb) { cb.checked = this.checked; }.bind(this));
                        ">
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php if ($invites === []) : ?>
                <tr>
                    <td colspan="7" class="text-center text-muted">
                        <?= e(__('Nothing Found')) ?>
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($invites as $row) : ?>
                    <tr>
                        <td><?= coloredname((int) $row['id']) ?></td>
                        <td><?= e($row['email'] ?? '') ?></td>
                        <td><?= e(get_user_class_name((int) ($row['class'] ?? 0))) ?></td>
                        <td><?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?></td>
                        <td><?= e(date('j F y', strtotime(user_timezone_date($row['last_access'] ?? '')))) ?></td>
                        <td>
                            <?php if (!empty($row['invited_by'])) : ?>
                                <?= coloredname((int) $row['invited_by']) ?>
                            <?php else : ?>
                                <?= e(__('Unknown User')) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <input type="checkbox" name="users[]" value="<?= (int) $row['id'] ?>">
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="text-center mt-3">
        <button type="submit" class="ttbtn ttbtn-danger"><?= e(__('Delete')) ?></button>
    </div>
</form>
<!-- === /Invited users table + bulk delete === -->

<?= $pager ?>

<?php
block_end();
theme_admin_footer();