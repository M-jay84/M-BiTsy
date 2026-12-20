<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Global peers overview (staff only).
 */

use Backend\Libs\Auth;
use Backend\Libs\Helpers\PeersHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Fetch peers via helper
// ------------------------------------------------------------------
$peers = PeersHelper::getPeers('admin', 0, Auth::user(), 'peers/admin?');
$count = (int) ($peers['count'] ?? 0);
$pager = $peers['pager'] ?? '';
$rows  = $peers['stmt'] ?? [];

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Peers'));
block_begin(__('Peers'));
theme_admin_panel();
render_flash();
?>

<p class="text-center"><?= sprintf(e(__('Many Peers')), $count) ?></p><br>

<!-- === Peers table === -->
<div class="table-responsive p-3">
    <table class="table table-striped">
        <thead>
            <tr>
                <th><?= e(__('User ID')) ?></th>
                <th><?= e(__('Name')) ?></th>
                <th><?= e(__('IP')) ?></th>
                <th><?= e(__('Port')) ?></th>
                <th><?= e(__('Uploaded')) ?></th>
                <th><?= e(__('Downloaded')) ?></th>
                <th><?= e(__('Peer ID')) ?></th>
                <th><?= e(__('Connected')) ?></th>
                <th><?= e(__('Seeding')) ?></th>
                <th><?= e(__('Started')) ?></th>
                <th><?= e(__('Last Action')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row) :
            $username = (int) ($row['userid'] ?? 0) !== 0
                ? coloredname((int) $row['userid'])
                : e($row['ip'] ?? '');

            $smallName = CutName(e($row['name'] ?? ''), 40);
            $seedColor = (($row['seeder'] ?? '') === 'yes') ? 'green' : 'red';
            $connColor = (($row['connectable'] ?? '') === 'yes') ? 'green' : 'red';
            $up        = (int) ($row['uploaded'] ?? 0);
            $down      = (int) ($row['downloaded'] ?? 0);
            $upColor   = $up < $down ? 'red' : ($up === 0 ? '' : 'green');
            ?>
            <tr>
                <td><?= $username ?></td>
                <td>
                    <a href="<?= e(url('torrent/view/' . (int) ($row['torrent'] ?? 0))) ?>">
                        <?= $smallName ?>
                    </a>
                </td>
                <td><?= e($row['ip'] ?? '') ?></td>
                <td><?= e((string) ($row['port'] ?? '')) ?></td>
                <td>
                    <?php if ($upColor !== '') : ?><span style="color:<?= e($upColor) ?>"><?php endif; ?>
                    <?= mksize($up) ?>
                    <?php if ($upColor !== '') : ?></span><?php endif; ?>
                </td>
                <td><?= mksize($down) ?></td>
                <td><?= e(substr((string) ($row['peer_id'] ?? ''), 0, 8)) ?></td>
                <td>
                    <span style="color:<?= e($connColor) ?>">
                        <?= e($row['connectable'] ?? '') ?>
                    </span>
                </td>
                <td>
                    <span style="color:<?= e($seedColor) ?>">
                        <?= e($row['seeder'] ?? '') ?>
                    </span>
                </td>
                <td><?= e(date('j F y', strtotime(user_timezone_date($row['started'] ?? '')))) ?></td>
                <td><?= e(date('j F y', strtotime(user_timezone_date($row['last_action'] ?? '')))) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<!-- === /Peers table === -->

<?= $pager ?>

<?php
block_end();
theme_admin_footer();