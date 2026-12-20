<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff report management.
 *
 * Filters by type and completed status.
 * Supports mark-complete and bulk delete.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Filter parameters
// ------------------------------------------------------------------
$type      = (string) get('type', '');
$completed = (int) get('completed', 0);

$allowedTypes = ['user', 'torrent', 'comment', 'forum', 'req'];
$where        = [];
$params       = [];
$pagerQ       = [];

if (in_array($type, $allowedTypes, true)) {
    $where[]  = 'type = ?';
    $params[] = $type;
    $pagerQ[] = 'type=' . rawurlencode($type);
}

if ($completed === 1) {
    $where[]  = 'complete = ?';
    $params[] = '1';
    $pagerQ[] = 'completed=1';
} else {
    $completed = 0;
    $where[]   = 'complete = ?';
    $params[]  = '0';
    $pagerQ[]  = 'completed=0';
}

$sqlWhere = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
$pagerStr = implode('&', $pagerQ);

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(id) FROM reports $sqlWhere",
    $params
)->fetchColumn();

[$pager, $limit] = pagination(
    25,
    $count,
    URLROOT . '/report/admin?' . $pagerStr . '&'
);

// ------------------------------------------------------------------
// Main query
// ------------------------------------------------------------------
$reports = DB::run(
    "SELECT reports.id, reports.dealtwith, reports.dealtby, reports.addedby,
            reports.votedfor, reports.votedfor_xtra, reports.reason, reports.type,
            users.username, reports.complete
     FROM reports
     INNER JOIN users ON reports.addedby = users.id
     $sqlWhere
     ORDER BY reports.id DESC
     $limit",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

$base = url('report/admin');

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Report'));
block_begin(__('Report'));
theme_admin_panel();
render_flash();
?>

<!-- === Filter controls === -->
<form id="sort" action="">
    <p class="text-center">
        <b><?= e(__('Type')) ?>:</b>
        <select
            name="type"
            class="form-control"
            style="display:inline-block;width:auto;"
            onchange="window.location='<?= e($base) ?>?type='+this.value+'&completed='+document.forms['sort'].completed.value"
        >
            <option value=""><?= e(__('All')) ?></option>
            <?php foreach (['user' => 'Users', 'torrent' => 'Torrent', 'comment' => 'Comment', 'forum' => 'Forum'] as $val => $lk) : ?>
                <option value="<?= e($val) ?>" <?= $type === $val ? 'selected' : '' ?>>
                    <?= e(__($lk)) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <b><?= e(__('Completed')) ?>:</b>
        <select
            name="completed"
            class="form-control"
            style="display:inline-block;width:auto;"
            onchange="window.location='<?= e($base) ?>?completed='+this.value+'&type='+document.forms['sort'].type.value"
        >
            <option value="0" <?= $completed === 0 ? 'selected' : '' ?>><?= e(__('No')) ?></option>
            <option value="1" <?= $completed === 1 ? 'selected' : '' ?>><?= e(__('Yes')) ?></option>
        </select>
    </p>
</form>
<!-- === /Filter controls === -->

<!-- === Reports table + bulk actions === -->
<form method="post" action="<?= e(url('report/adminsubmit')) ?>" id="reports">
    <?= csrf_field() ?>

    <div class="table-responsive p-3">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Reported By')) ?></th>
                    <th><?= e(__('Type')) ?></th>
                    <th><?= e(__('Reason')) ?></th>
                    <th><?= e(__('Dealt With')) ?></th>
                    <th>
                        <input type="checkbox" name="checkall" onclick="checkAll(this.form.id);">
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($reports as $row) :
                $dealtwith = ((int) ($row['dealtby'] ?? 0) > 0)
                    ? coloredname((int) $row['dealtby'])
                    : e(__('No'));
                ?>
                <tr>
                    <td><?= coloredname((int) ($row['addedby'] ?? 0)) ?></td>
                    <td><?= e($row['type'] ?? '') ?></td>
                    <td><?= e($row['reason'] ?? '') ?></td>
                    <td><?= $dealtwith ?></td>
                    <td>
                        <input type="checkbox" name="ids[]" value="<?= (int) ($row['id'] ?? 0) ?>">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="text-center">
        <?php if ($completed !== 1) : ?>
            <button type="submit" class="ttbtn" name="mark" value="1">
                <?= e(__('Mark Complete')) ?>
            </button>
        <?php endif; ?>
        <button type="submit" class="ttbtn" name="delete" value="1">
            <?= e(__('Delete')) ?>
        </button>
    </div>
</form>
<!-- === /Reports table + bulk actions === -->

<?= $pager ?>

<?php
block_end();
theme_admin_footer();