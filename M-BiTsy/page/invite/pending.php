<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff list of pending (not yet confirmed) invited users.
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
    "SELECT COUNT(*) FROM users WHERE status = 'pending' AND invited_by > 0"
)->fetchColumn();

[$pager, $limit] = pagination(25, $count, url('invite/pending') . '?');

// ------------------------------------------------------------------
// Fetch pending invited users
// ------------------------------------------------------------------
$invites = DB::run(
    "SELECT u.id, u.username, u.email, u.added, u.invited_by
     FROM users u
     WHERE u.status = 'pending' AND u.invited_by > 0
     ORDER BY u.added DESC
     $limit"
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Pending Invite'));
block_begin(__('Pending Invite'));
theme_admin_panel();
render_flash();
?>

<!-- === Navigation === -->
<p class="text-center mb-3">
    <a href="<?= e(url('invite/admin')) ?>" class="ttbtn">
        <?= e(__('Invited User')) ?>
    </a>
</p>
<!-- === /Navigation === -->

<p class="text-center">
    <?= e(__('Pending Invite')) ?>: <b><?= number_format($count) ?></b>
</p><br>

<!-- === Pending invites table + bulk delete === -->
<form method="post" action="<?= e(url('invite/adminsubmit')) ?>" id="pending">
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="pending">

    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    <th><?= e(__('Name')) ?></th>
                    <th><?= e(__('Email')) ?></th>
                    <th><?= e(__('Invited')) ?></th>
                    <th><?= e(__('Invited By')) ?></th>
                    <th>
                        <input type="checkbox" onclick="
                            document.querySelectorAll('#pending input[name=\'users[]\']')
                                .forEach(function (cb) { cb.checked = this.checked; }.bind(this));
                        ">
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php if ($invites === []) : ?>
                <tr>
                    <td colspan="5" class="text-center text-muted">
                        <?= e(__('Nothing Found')) ?>
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($invites as $row) : ?>
                    <tr>
                        <td><?= coloredname((int) $row['id']) ?></td>
                        <td><?= e($row['email'] ?? '') ?></td>
                        <td><?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?></td>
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
<!-- === /Pending invites table + bulk delete === -->

<?= $pager ?>

<?php
block_end();
theme_admin_footer();