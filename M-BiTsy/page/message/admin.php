<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff message spy + mass PM interface.
 *
 * Requires class > 6.
 * Mass PM modal is restricted to user id 1.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Access check (class > 6)
// ------------------------------------------------------------------
if (!Auth::check() || (int) ($currentUser->class ?? 0) <= 6) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(*) FROM messages WHERE location IN ('in','both')"
)->fetchColumn();

[$pager, $limit] = pagination(40, $count, url('message/admin?'));

// ------------------------------------------------------------------
// Fetch messages + groups for mass-PM
// ------------------------------------------------------------------
$messages = DB::run(
    "SELECT * FROM messages
     WHERE location IN ('in','both')
     ORDER BY id DESC
     $limit"
)->fetchAll(PDO::FETCH_ASSOC);

$groups = DB::run(
    'SELECT group_id, level FROM `groups` ORDER BY group_id'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Message'));
block_begin(__('Message'));
theme_admin_panel();
render_flash();
?>

<?php if ((int) $currentUser->id === 1) : ?>
    <!-- === Mass PM button (user id 1 only) === -->
    <div class="text-center">
        <a href="#" class="ttbtn"
           onclick="document.getElementById('messageModal').classList.add('open'); return false;">
            <?= e(__('Create Mass')) ?>
        </a>
    </div><br>
    <!-- === /Mass PM button === -->
<?php endif; ?>

<!-- === Message spy table + bulk delete === -->
<form id="delete" method="post" action="<?= e(url('message/admindelete')) ?>">
    <?= csrf_field() ?>

    <div class="table-responsive p-1">
        <table class="table tt-table">
            <thead>
                <tr>
                    <th>
                        <input type="checkbox" name="checkall" onclick="checkAll(this.form.id);">
                    </th>
                    <th><?= e(__('Sender')) ?></th>
                    <th><?= e(__('Receiver')) ?></th>
                    <th><?= e(__('Added')) ?></th>
                    <th><?= e(__('Text')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($messages as $arr) : ?>
                <tr>
                    <td>
                        <input type="checkbox" name="ids[]" value="<?= (int) ($arr['id'] ?? 0) ?>">
                    </td>
                    <td><?= coloredname((int) ($arr['sender'] ?? 0)) ?></td>
                    <td><?= coloredname((int) ($arr['receiver'] ?? 0)) ?></td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($arr['added'] ?? '')))) ?></td>
                    <td><?= e(strip_tags((string) ($arr['msg'] ?? ''))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Delete')) ?></button>
    </p>
</form>
<!-- === /Message spy table + bulk delete === -->

<?= $pager ?>

<?php if ((int) $currentUser->id === 1) : ?>

    <!-- === Mass PM modal === -->
    <form id="submit" method="post" action="<?= e(url('message/submitmasspm')) ?>">
        <?= csrf_field() ?>
        <div class="modal" id="messageModal">
            <div class="modal-dialog" style="max-width: 450px; width: 95%; margin: 30px auto;">
                <div class="modal-content" style="max-height: 85vh; overflow-y: auto;">
                    <div class="modal-body">
                        <p class="text-center"><?= e(__('Message Spy')) ?></p>
                        <div class="form-group">
                            <label><?= e(__('Groups')) ?></label><br>
                            <?php foreach ($groups as $row) : ?>
                                <label>
                                    <input type="checkbox" name="classes[]"
                                           value="<?= (int) ($row['group_id'] ?? 0) ?>">
                                    <?= e($row['level'] ?? '') ?>
                                </label><br>
                            <?php endforeach; ?>
                        </div>

                        <div class="form-group">
                            <?= e(__('Sender')) ?>:
                            <label>
                                <input name="sender" type="radio" value="self" checked>
                                <?= e((string) ($currentUser->username ?? '')) ?>
                            </label>
                            <label>
                                <input name="sender" type="radio" value="system">
                                <?= e(__('System')) ?>
                            </label>
                        </div>

                        <div class="form-group">
                            <input type="text" class="form-control fullwidth"
                                   name="subject" placeholder="<?= e(__('Subject')) ?>">
                        </div>

                        <?php textbbcode('submit', 'msg'); ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="ttbtn"
                                onclick="document.getElementById('messageModal').classList.remove('open');">
                            <?= e(__('Close')) ?>
                        </button>
                        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- === /Mass PM modal === -->
<?php endif; ?>

<?php
block_end();
theme_admin_footer();