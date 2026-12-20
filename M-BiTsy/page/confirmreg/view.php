<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff page: pending registrations awaiting confirmation.
 *
 * Lists users with status = pending and invited_by = 0.
 * Staff can bulk confirm or delete selected accounts.
 *
 * Route: /confirmreg/view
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
    'SELECT COUNT(id) FROM users WHERE status = ? AND invited_by != ?',
    ['pending', 0]
)->fetchColumn();

[$pager, $limit] = pagination(25, $count, url('confirmreg/view?'));

// ------------------------------------------------------------------
// Fetch pending (non-invite) registrations
// ------------------------------------------------------------------
$users = DB::run(
    'SELECT id, username, email, added, ip
     FROM users
     WHERE status = ? AND invited_by = ?
     ORDER BY added DESC
    ' . $limit,
    ['pending', 0]
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Reg Confirm'));
block_begin(__('Reg Confirm'));
theme_admin_panel();
render_flash();
?>

<p class="text-center">
    <b><?= (int) $count ?></b> <?= e(__('Users')) ?>
</p><br>

<div class="text-center p-2">
    <select name="action" class="form-control" style="max-width:220px;display:inline-block;">
        <option value="confirm"><?= e(__('Confirm')) ?></option>
        <option value="delete"><?= e(__('Delete')) ?></option>
    </select>
     <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
</div>

<!-- === Pending registrations table + bulk actions === -->
<form method="post" action="<?= e(url('confirmreg/submit')) ?>" id="confirmreg">
    <?= csrf_field() ?>

    <div class="table-responsive p-3">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Username')) ?></th>
                    <th><?= e(__('Email')) ?></th>
                    <th><?= e(__('Added')) ?></th>
                    <th><?= e(__('IP')) ?></th>
                    <th>
                        <input type="checkbox" name="checkall" onclick="checkAll(this.form.id);">
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $row) : ?>
                <tr>
                    <td><?= e((string) ($row['username'] ?? '')) ?></td>
                    <td><?= e((string) ($row['email'] ?? '')) ?></td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?></td>
                    <td><?= e((string) ($row['ip'] ?? '----')) ?></td>
                    <td>
                        <input type="checkbox" name="ids[]" value="<?= (int) ($row['id'] ?? 0) ?>">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

    </div>
</form>
<!-- === /Pending registrations table + bulk actions === -->

<?= $pager ?>

<?php
block_end();
theme_admin_footer();