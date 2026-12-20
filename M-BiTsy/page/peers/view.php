<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Peers list for a user or torrent.
 *
 * Route: /peers/view/{type}/{id}
 *
 * Respects user privacy settings (strong privacy hides list
 * unless viewer is the owner, staff, or has control panel access).
 */

use Backend\Libs\Auth;
use Backend\Libs\Helpers\PeersHelper;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$currentUser = Auth::user();
$type        = (string) router_param(0, '');
$id          = (int) router_param(1, 0);

if ($id < 1 && $type !== 'admin') {
    redirect('home', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Fetch peers via helper
// ------------------------------------------------------------------
$peers = PeersHelper::getPeers($type, $id, $currentUser, "peers/view/{$type}/{$id}?");
$user  = $peers['user'] ?? [];
$rows  = $peers['stmt'] ?? [];
$pager = $peers['pager'] ?? '';
$title = $peers['title'] ?? __('Peers');

$pageTitle = is_string($title) ? strip_tags($title) : __('Peers');

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header($pageTitle);
block_begin($pageTitle);
render_flash();

// Privacy gate: strong privacy hides list unless owner/staff/control_panel
$canSee = true;

if ($user !== []) {
    $canSee = ($user['privacy'] ?? '') !== 'strong'
        || ($currentUser->control_panel ?? '') === 'yes'
        || (int) $currentUser->id === (int) ($user['id'] ?? 0)
        || Auth::isStaff();
}

if ($canSee) :
?>
    <!-- === Seeding / Leeching tabs === -->
    <p class="text-center">    
        <a href="<?= e(url('peers/view/seeding/' . $user['id'])) ?>" title="<?= e(__('Peers')) ?>">
             <button type="submit" class="ttbtn"><?= e(__('Seeding')) ?></button>
        </a> &nbsp;
        <a href="<?= e(url('peers/view/leeching/' . $user['id'])) ?>" title="<?= e(__('Peers')) ?>">
            <button type="submit" class="ttbtn"><?= e(__('Leeching')) ?></button>
        </a>
    </p><br>
    <!-- === /Seeding / Leeching tabs === -->

    <!-- === Peers table === -->
    <div class="table-responsive p-3">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Name')) ?></th>
                    <th><?= e(__('Size')) ?></th>
                    <th><?= e(__('Uploaded')) ?></th>
                    <th><?= e(__('Downloaded')) ?></th>
                    <th><?= e(__('Ratio')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $arr) :
                $ratio = ((int) ($arr['downloaded'] ?? 0) > 0)
                    ? number_format((int) ($arr['uploaded'] ?? 0) / (int) $arr['downloaded'], 1)
                    : '---';
                ?>
                <tr>
                    <td>
                        <a href="<?= e(url('torrent/view/' . (int) ($arr['torrent'] ?? 0) . '/hit')) ?>">
                            <b><?= e($arr['name'] ?? '') ?></b>
                        </a>
                    </td>
                    <td><?= mksize($arr['size'] ?? 0) ?></td>
                    <td><?= mksize($arr['uploaded'] ?? 0) ?></td>
                    <td><?= mksize($arr['downloaded'] ?? 0) ?></td>
                    <td><?= get_ratio_color($ratio) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?= $pager ?>
    </div>
    <!-- === /Peers table === -->
<?php
else :
    echo '<p>' . e(__('User Private')) . '</p>';
endif;

block_end();
theme_footer();