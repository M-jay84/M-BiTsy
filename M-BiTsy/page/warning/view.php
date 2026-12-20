<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * View warnings for a user.
 *
 * Route: /warning/view/{userId}
 *
 * Owner or staff can view.
 * Staff can add / delete warnings and disable the account.
 * Users with delete_users + control_panel can permanently delete the account.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();
$userId      = (int) router_param(0, 0);

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if ($userId < 1) {
    redirect('home', __('Missing ID'), 'info');
}

if (!Auth::isStaff() && (int) $currentUser->id !== $userId) {
    redirect('home', __('No Permission'), 'info');
}

// Fetch user info (for status display)
$user = DB::run(
    'SELECT id, username, warned, ratiowarned, enabled, downloadbanned FROM users WHERE id = ? LIMIT 1',
    [$userId]
)->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    redirect('home', __('User not found'), 'info');
}

$warnings = DB::run(
    'SELECT * FROM warnings WHERE userid = ? ORDER BY id DESC',
    [$userId]
)->fetchAll(PDO::FETCH_ASSOC);

$title = __('Warnings') . ' - ' . strip_tags(coloredname($userId));

theme_header($title);
block_begin($title);
render_flash();
?>

<!-- === Status summary === -->
<div class="border-box rounded p-3 mb-3" style="text-align:center;">
    <strong><?= e(__('Status')) ?>:</strong>
    <?= ($user['warned'] ?? '') === 'yes' ? '<span class="text-danger">_' . __('Warned') . '</span>' : '<span class="text-success">' . __('No active warning') . '</span>' ?>
    &nbsp;|&nbsp;
    <?= ($user['ratiowarned'] ?? '') === 'yes' ? '<span class="text-warning">' . __('Ratio Warned') . '</span>' : '<span class="text-success">' . __('Ratio OK') . '</span>' ?>
    &nbsp;|&nbsp;
    <?= ($user['enabled'] ?? '') === 'yes' ? '<span class="text-success">' . __('Enabled') . '</span>' : '<span class="text-danger">' . __('Disabled') . '</span>' ?>
    <?php if (($user['downloadbanned'] ?? '') === 'yes') : ?>
        &nbsp;|&nbsp; <span class="text-danger">Download Banned</span>
    <?php endif; ?>
</div>
<!-- === /Status summary === -->

<?php if (Auth::isStaff()) : ?>
<!-- === Add warning button === -->
<p class="text-center">
    <button type="button" class="ttbtn"
            onclick="document.getElementById('addModal').classList.add('open')">
        <?= e(__('Add Warning')) ?>
    </button>
</p><br>
<!-- === /Add warning button === -->

    <!-- === Delete selected warnings form === -->
    <form method="post" action="<?= e(url('warning/delete/' . $userId)) ?>" id="deleteall">
        <?= csrf_field() ?>
<?php endif; ?>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(__('Added')) ?></th>
                <th><?= e(__('Expire')) ?></th>
                <th><?= e(__('Reason')) ?></th>
                <th><?= e(__('Warned By')) ?></th>
                <th><?= e(__('Type')) ?></th>
                <th><?= e(__('Active')) ?></th>
                <?php if (Auth::isStaff()) : ?>
                    <th>
                        <?= e(__('Action')) ?>
                        <input type="checkbox" onclick="checkAll(this.form.id)">
                    </th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($warnings)) : ?>
            <tr>
                <td colspan="<?= Auth::isStaff() ? 7 : 6 ?>" class="text-center">
                    <?= e(__('No warnings found')) ?>
                </td>
            </tr>
        <?php else : ?>
            <?php foreach ($warnings as $row) :
                $isActive = ($row['active'] ?? '') === 'yes';

                // Show only the date part if time is present
                $addedDate  = date('j M y H.i', strtotime(user_timezone_date($row['added'] ?? '')));
                $expiryDate = date('j M y H.i', strtotime(user_timezone_date($row['expiry'] ?? '')));
                ?>
                <tr class="<?= $isActive ? '' : 'text-muted' ?>">
                    <td><?= e($addedDate) ?></td>
                    <td><?= e($expiryDate) ?></td>
                    <td><?= format_comment($row['reason'] ?? '') ?></td>
                    <td><?= coloredname((int) ($row['warnedby'] ?? 0)) ?></td>
                    <td><?= e((string) ($row['type'] ?? '')) ?></td>
                    <td>
                        <?= $isActive
                            ? '<span class="text-danger">_' . __('Yes') . '</span>'
                            : '<span class="text-muted">' . __('No') . '</span>' ?>
                    </td>
                    <?php if (Auth::isStaff()) : ?>
                        <td>
                            <input type="checkbox" name="ids[]" value="<?= (int) $row['id'] ?>">
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if (Auth::isStaff()) : ?>
        <?php if (!empty($warnings)) : ?>
            <p class="text-center">
                <button type="submit" class="ttbtn"><?= e(__('Disable Selected')) ?></button>
            </p>
        <?php endif; ?>
    </form><br>
    <!-- === /Delete selected warnings form === -->
<?php endif; ?>

<?php if (Auth::isStaff()) : ?>
    <!-- === Ban / Disable Account === -->
    <div class="border-box rounded p-3 mt-4">
        <form method="post" action="<?= e(url('warning/ban/' . $userId)) ?>" onsubmit="return confirm('<?= e(__('Are you sure you want to disable this account?')) ?>');">
            <?= csrf_field() ?>
            <div class="text-center">
                <p><b><?= e(__('Disable Account')) ?></b></p>
                <label for="banreason"><?= e(__('Reason')) ?></label>
                <input type="text" name="reason" id="banreason" class="fullwidth" required>
                <br><br>
                <button type="submit" class="ttbtn">
                    <b><?= e(__('Disable / Ban User')) ?></b>
                </button>
            </div>
        </form>
    </div>
    <!-- === /Ban / Disable Account === -->
<?php endif; ?>

<?php if (
    ($currentUser->delete_users ?? '') === 'yes'
    && ($currentUser->control_panel ?? '') === 'yes'
) : ?>
    <!-- === Permanent delete account === -->
    <div class="border-box rounded p-3 mt-3">
        <form method="post" action="<?= e(url('profile/delete/' . $userId)) ?>" onsubmit="return confirm('<?= e(__('This will permanently delete the account. Continue?')) ?>');">
            <?= csrf_field() ?>
            <div class="text-center">
                <p><b><?= e(__('Delete User Permanently')) ?></b></p>
                <label for="delreason"><?= e(__('Reason')) ?></label>
                <input type="text" name="delreason" id="delreason" class="fullwidth" required>
                <br><br>
                <button type="submit" class="ttbtn">
                    <b><?= e(__('Delete Account')) ?></b>
                </button>
            </div>
        </form>
    </div>
    <!-- === /Permanent delete account === -->
<?php endif; ?>

<?php if (Auth::isStaff()) : ?>
    <!-- === Add warning modal === -->
    <div class="modal" id="addModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="<?= e(url('warning/submit/' . $userId)) ?>">
                    <?= csrf_field() ?>

                    <div class="modal-body">
                        <label for="reason"><?= e(__('Reason')) ?></label>
                        <textarea name="reason" id="reason" rows="5"
                                  class="fullwidth" required></textarea>

                        <br><br>

                        <label for="expiry"><?= e(__('Days until expiry')) ?></label>
                        <input type="number" name="expiry" id="expiry"
                               min="1" value="30" required>

                        <br><br>

                        <label for="type"><?= e(__('Type')) ?></label>
                        <input type="text" name="type" id="type"
                               value="Manual" required>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="ttbtn"
                                onclick="document.getElementById('addModal').classList.remove('open')">
                            <?= e(__('Close')) ?>
                        </button>

                        <button type="submit" class="ttbtn">
                            <?= e(__('Submit Warning')) ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- === /Add warning modal === -->
<?php endif; ?>

<?php
block_end();
theme_footer();