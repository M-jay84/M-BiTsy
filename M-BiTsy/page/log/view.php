<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Site log viewer (staff only).
 *
 * Optional search by log text prefix.
 * Supports bulk delete via log/submit.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Optional search filter
// ------------------------------------------------------------------
$search = input_string('search') ?: (string) router_param(0, '');
$where  = '';
$params = [];

if ($search !== '') {
    $where  = 'WHERE txt LIKE ?';
    $params = [$search . '%'];
}

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run("SELECT COUNT(*) FROM log $where", $params)->fetchColumn();

[$pager, $limit] = pagination(25, $count, url('log/view?'));

// ------------------------------------------------------------------
// Fetch log entries
// ------------------------------------------------------------------
$logs = DB::run(
    "SELECT id, added, txt FROM log $where ORDER BY id DESC $limit",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Site Log'));
block_begin(__('Site Log'));
theme_admin_panel();
render_flash();
?>

<!-- === Search form === -->
<form method="post" action="<?= e(url('log/view')) ?>">
    <?= csrf_field() ?>
    <p class="border-box p-2 rounded text-center">
        <?= e(__('Search')) ?>:
        <input
            type="text"
            size="30"
            name="search"
            value="<?= e($search) ?>"
            class="form-control"
            style="display:inline-block;width:auto;max-width:260px;"
        >
        <button type="submit" class="ttbtn"><?= e(__('Search')) ?></button>
    </p>
</form>
<!-- === /Search form === -->

<!-- === Log table + bulk delete === -->
<form id="sitelog" action="<?= e(url('log/submit')) ?>" method="post">
    <?= csrf_field() ?>

    <div class="table-responsive p-3">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Event')) ?></th>
                    <th><?= e(__('Date')) ?></th>
                    <th><?= e(__('Time')) ?></th>
                    <th>
                        <input type="checkbox" name="checkall" onclick="checkAll(this.form.id)">
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($logs as $row) :
                $added = date('j F y', strtotime(user_timezone_date($row['added'] ?? '')));
                $date  = $added;
                $time  = '';

                if (str_contains($added, ' ')) {
                    [$date, $time] = explode(' ', $added, 2);
                }
                ?>
                <tr>
                    <td><?= format_comment((string) ($row['txt'] ?? '')) ?></td>
                    <td><?= e($date) ?></td>
                    <td><?= e($time) ?></td>
                    <td>
                        <input type="checkbox" name="ids[]" value="<?= (int) ($row['id'] ?? 0) ?>">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
    </div>
</form>
<!-- === /Log table + bulk delete === -->

<?= $pager ?>

<?php
block_end();
theme_admin_footer();