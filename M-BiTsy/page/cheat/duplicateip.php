<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff tool: list users sharing the same IP address.
 *
 * Shows one row per user that shares an IP with at least one other account.
 * The count column links to a user search filtered by that IP.
 *
 * Route: /cheat/duplicateip
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Count distinct IPs that appear more than once
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(*) FROM (
        SELECT ip
        FROM users
        WHERE ip IS NOT NULL AND ip != ''
        GROUP BY ip
        HAVING COUNT(*) > 1
     ) t"
)->fetchColumn();

if ($count < 1) {
    redirect('admin/admincp', __('Nothing Found'), 'info');
}

[$pager, $limit] = pagination(25, $count, url('cheat/duplicateip?'));

// ------------------------------------------------------------------
// Fetch users that share an IP
// ------------------------------------------------------------------
$rows = DB::run(
    "SELECT u.id, u.username, u.class, u.email, u.ip, u.added, u.last_access,
            x.cnt AS count
     FROM users u
     INNER JOIN (
         SELECT ip, COUNT(*) AS cnt
         FROM users
         WHERE ip IS NOT NULL AND ip != ''
         GROUP BY ip
         HAVING COUNT(*) > 1
     ) x ON x.ip = u.ip
     ORDER BY x.cnt DESC, u.ip ASC, u.id ASC
     $limit"
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Duplicate IP'));
block_begin(__('Duplicate IP'));
theme_admin_panel();
render_flash();
?>

<!-- === Duplicate IP table === -->
<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(__('Username')) ?></th>
                <th><?= e(__('Userclass')) ?></th>
                <th><?= e(__('Email')) ?></th>
                <th><?= e(__('IP')) ?></th>
                <th><?= e(__('Added')) ?></th>
                <th><?= e(__('Count')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row) : ?>
            <tr>
                <td><?= coloredname((int) $row['id']) ?></td>
                <td><?= (int) ($row['class'] ?? 0) ?></td>
                <td><?= e($row['email'] ?? '') ?></td>
                <td><?= e($row['ip'] ?? '') ?></td>
                <td><?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?></td>
                <td>
                    <a href="<?= e(url('users/search?ip=' . rawurlencode((string) $row['ip']))) ?>">
                        <?= (int) $row['count'] ?>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<!-- === /Duplicate IP table === -->

<?= $pager ?>

<?php
block_end();
theme_admin_footer();