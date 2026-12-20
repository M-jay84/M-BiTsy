<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff tool: list inactive users.
 *
 * Route: /inactive/view/{days?}
 *
 * Supports changing the day threshold via POST (action=cday).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Day threshold (default 30; changeable via POST)
// ------------------------------------------------------------------
$days = (int) 30;

if (is_post()) {
    if (!csrf_verify()) {
        redirect('inactive/view', __('Invalid Request'), 'info');
    }

    $days = input_int('cday', 0);

    if ($days < 1) {
        $days = 30;
    }
}

// ------------------------------------------------------------------
// Fetch users inactive longer than the threshold
// ------------------------------------------------------------------
$cutoff = date(
    'Y-m-d H:i:s',
    (int) time() - ($days * 86400)
);

$users = DB::run(
    'SELECT id, username, class, email, uploaded, downloaded,
            last_access, ip, added
     FROM users
     WHERE last_access < ?
     ORDER BY last_access ASC',
    [$cutoff]
)->fetchAll(PDO::FETCH_ASSOC);

$count = count($users);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Inactive'));
block_begin(__('Inactive'));
theme_admin_panel();
render_flash();
?>

<!-- === Day threshold form === -->
<div class="border-box rounded p-2 text-center">
    <form action="<?= e(url('inactive/view')) ?>" method="post">
        <?= csrf_field() ?>
        <?= e(__('Days')) ?>
        <input
            type="text"
            name="cday"
            size="10"
            value="<?= e((string) $days) ?>"
            maxlength="3"
            class="form-control"
            style="display:inline-block;width:auto;"
        >
        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
    </form>
</div>
<!-- === /Day threshold form === -->

<h5 class="text-center">
    <?= $count ?> <?= e(__('Inactive For')) ?> <?= $days ?> <?= e(__('Days')) ?>
</h5>

<!-- === Inactive users table + bulk actions === -->
<form id="inactive" action="<?= e(url('inactive/submit')) ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="cday" value="<?= (int) $days ?>">

    <div class="table-responsive p-3">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Username')) ?></th>
                    <th><?= e(__('Class')) ?></th>
                    <th><?= e(__('IP')) ?></th>
                    <th><?= e(__('Ratio')) ?></th>
                    <th><?= e(__('Joined')) ?></th>
                    <th><?= e(__('Last Visit')) ?></th>
                    <th>
                        <input type="checkbox" name="checkall" onclick="checkAll(this.form.id);">
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $row) :
                $downloaded = (float) ($row['downloaded'] ?? 0);
                $uploaded   = (float) ($row['uploaded'] ?? 0);
                $ratio      = $downloaded > 0
                    ? number_format($uploaded / $downloaded, 1)
                    : '---';

                $lastSeen = empty($row['last_access'])
                    ? __('Never')
                    : date('j F y', strtotime(user_timezone_date($row['last_access']))) . ' ' . __('Ago');

                $joined = (string) ($row['added'] ?? '');
                if (str_contains($joined, ' ')) {
                    $joined = substr($joined, 0, (int) strpos($joined, ' '));
                }

                $ip = ($row['ip'] !== '' && $row['ip'] !== null)
                    ? (string) $row['ip']
                    : '----';
                ?>
                <tr>
                    <td><?= coloredname((int) ($row['id'] ?? 0)) ?></td>
                    <td><?= e(get_user_class_name((int) ($row['class'] ?? 0))) ?></td>
                    <td><?= e($ip) ?></td>
                    <td>
                        <b><?= get_ratio_color($ratio) ?></b>
                        <b>DL: <?= mksize((int) $downloaded) ?></b> |
                        <b>Up: <?= mksize((int) $uploaded) ?></b>
                    </td>
                    <td><?= e($joined) ?></td>
                    <td><?= e($lastSeen) ?></td>
                    <td>
                        <input type="checkbox" name="users[]" value="<?= (int) ($row['id'] ?? 0) ?>">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table><br>

        <div class="text-center p-2">
            <select name="action" class="form-control" style="max-width:220px;display:inline-block;">
                <option value="mail"><?= e(__('PM')) ?></option>
                <option value="deluser"><?= e(__('Delete Users')) ?></option>
                <option value="disable"><?= e(__('Disabled Accounts')) ?></option>
            </select>
            <button type="submit" class="ttbtn" name="submit" value="1">
                <?= e(__('Submit')) ?>
            </button>
        </div>
    </div>
</form>
<!-- === /Inactive users table + bulk actions === -->

<?php
block_end();
theme_admin_footer();