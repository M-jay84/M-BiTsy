<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff tool: list users with unusually high upload totals.
 *
 * Filters by:
 *  - minimum uploaded bytes (MB)
 *  - activity within the last N days
 *
 * Route: /cheat/view
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Accept filter values from POST or GET
// ------------------------------------------------------------------
$megabytes = (int) input_int('megabts', 1024);
$daysAgo   = (int) input_int('daysago', 30);

$bytesOver = $megabytes * 1048576; // MB → bytes
$since     = date('Y-m-d H:i:s', time() - ($daysAgo * 86400));

// ------------------------------------------------------------------
// Fetch matching users
// ------------------------------------------------------------------
$users = DB::run(
    "SELECT id, username, uploaded, downloaded, added, last_access
     FROM users
     WHERE status = 'confirmed'
       AND enabled = 'yes'
       AND last_access >= ?
       AND uploaded > ?
     ORDER BY uploaded DESC
     LIMIT 200",
    [$since, $bytesOver]
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Cheat'));
block_begin(__('Cheat'));
theme_admin_panel();
render_flash();
?>

<!-- === Filter form === -->
<form method="post" action="<?= e(url('cheat/view')) ?>" class="border-box mb-3">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="daysago"><?= e(__('No Of Days')) ?></label>
        <input
            type="number"
            name="daysago"
            id="daysago"
            class="form-control"
            value="<?= (int) $daysAgo ?>"
            min="1"
            max="365"
        >
    </div>

    <div class="form-group">
        <label for="megabts"><?= e(__('MB Uploaded')) ?></label>
        <input
            type="number"
            name="megabts"
            id="megabts"
            class="form-control"
            value="<?= (int) $megabytes ?>"
            min="1"
        >
    </div>

    <p class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
    </p>
</form><br>
<!-- === /Filter form === -->

<p class="text-center">
    <?= count($users) ?> users — last <?= (int) $daysAgo ?> days —
    uploaded &gt; <?= e(mksize($bytesOver)) ?>
</p><br>

<!-- === High-upload users table === -->
<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(__('Username')) ?></th>
                <th><?= e(__('Uploaded')) ?></th>
                <th><?= e(__('Downloaded')) ?></th>
                <th><?= e(__('Ratio')) ?></th>
                <th><?= e(__('Avg Upload')) ?></th>
                <th><?= e(__('PM')) ?></th>
                <th><?= e(__('Joined')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $row) :
            $uploaded   = (float) ($row['uploaded'] ?? 0);
            $downloaded = (float) ($row['downloaded'] ?? 0);
            $ratio      = $downloaded > 0 ? number_format($uploaded / $downloaded, 2) : '---';

            $joinedTs = strtotime((string) ($row['added'] ?? '')) ?: time();
            $days     = max(1, (int) floor((time() - $joinedTs) / 86400));
            $avgUp    = $uploaded / $days;
            ?>
            <tr>
                <td><?= coloredname((int) $row['id']) ?></td>
                <td><?= mksize($uploaded) ?></td>
                <td><?= mksize($downloaded) ?></td>
                <td><?= get_ratio_color($ratio) ?></td>
                <td><?= mksize($avgUp) ?>/day</td>
                <td>
                    <a href="<?= e(url('message/create/' . (int) $row['id'])) ?>">PM</a>
                </td>
                <td><?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<!-- === /High-upload users table === -->

<?php
block_end();
theme_admin_footer();