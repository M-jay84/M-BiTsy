<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff HnR / Snatch management list.
 *
 * Modes: hnr | pending | allcomplete | allseeded
 * Bulk-clear selected HnR records via snatch/adminsubmit.
 */

use Backend\Libs\Auth;
use Backend\Libs\Helpers\SnatchedHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Mode selection
// ------------------------------------------------------------------
$mode = (string) (router_param(0, '') ?? 'hnr');
$allowed = ['hnr', 'pending', 'allcomplete', 'allseeded'];
if (!in_array($mode, $allowed, true)) {
    $mode = 'hnr';
}

// ------------------------------------------------------------------
// Fetch data via helper
// ------------------------------------------------------------------
$snatched = SnatchedHelper::join($mode);
$count    = (int) ($snatched['count'] ?? 0);
$pager    = $snatched['pager'] ?? '';
$rows     = $snatched['stmt'] ?? [];

$seedLimit = SnatchedHelper::seedLimit();

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('HNR'));
block_begin(__('HNR / Snatch'));
theme_admin_panel();
render_flash();
?>

<!-- === Mode tabs === -->
<div class="mb-3 text-center">
    <a class="ttbtn<?= $mode === 'hnr' ? ' active' : '' ?>" href="<?= e(url('snatch/admin/hnr')) ?>">
        <?= e(__('Hit & Run')) ?>
    </a>
    <a class="ttbtn<?= $mode === 'pending' ? ' active' : '' ?>" href="<?= e(url('snatch/admin/pending')) ?>">
        <?= e(__('Pending Warn')) ?>
    </a>
    <a class="ttbtn<?= $mode === 'allcomplete' ? ' active' : '' ?>" href="<?= e(url('snatch/admin/allcomplete')) ?>">
        <?= e(__('Completed')) ?>
    </a>
    <a class="ttbtn<?= $mode === 'allseeded' ? ' active' : '' ?>" href="<?= e(url('snatch/admin/allseeded')) ?>">
        <?= e(__('Seeded Enough')) ?>
    </a>
</div>
<!-- === /Mode tabs === -->

<!-- === Summary === -->
<div class="text-center mb-2">
    <?= e(__('We Have X Snatch', $count)) ?>
    <small class="text-muted">
        (<?= e(__('Required seed time')) ?>: <?= e(gmdate('H:i:s', $seedLimit)) ?> / <?= (int) ($seedLimit / 3600) ?>h)
    </small>
</div><br>
<!-- === /Summary === -->

<?php if ($mode === 'hnr' || $mode === 'pending') : ?>
<!-- === Bulk-clear form (only for HnR / pending) === -->
<form method="post" action="<?= e(url('snatch/adminsubmit')) ?>" id="snatched">
    <?= csrf_field() ?>
    <input type="hidden" name="return_mode" value="<?= e($mode) ?>">
<?php endif; ?>

    <!-- === Snatch table === -->
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Name')) ?></th>
                    <th><?= e(__('User')) ?></th>
                    <th><?= e(__('Uploaded')) ?></th>
                    <th><?= e(__('Downloaded')) ?></th>
                    <th><?= e(__('Seed Time')) ?></th>
                    <th><?= e(__('Started')) ?></th>
                    <th><?= e(__('Last Action')) ?></th>
                    <th><?= e(__('HnR')) ?></th>
                    <th><?= e(__('Warn')) ?></th>
                    <?php if ($mode === 'hnr' || $mode === 'pending') : ?>
                        <th>
                            <input type="checkbox" onclick="checkAll(this.form.id)">
                        </th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row) : ?>
                <tr>
                    <td>
                        <a href="<?= e(url('torrent/view/' . (int) $row['tid'])) ?>">
                            <?= e(CutName((string) $row['name'], 35)) ?>
                        </a>
                    </td>
                    <td><?= coloredname((int) $row['uid']) ?></td>
                    <td><span class="text-success"><?= mksize((int) $row['upload']) ?></span></td>
                    <td><span class="text-danger"><?= mksize((int) $row['download']) ?></span></td>
                    <td>
                        <?php
                        // last_time is total seconds — format as duration
                        $secs = (int) $row['last_time'];
                        echo e(sprintf('%02d:%02d:%02d', floor($secs / 3600), floor(($secs % 3600) / 60), $secs % 60));
                        ?>
                        <?php if (!empty($row['seeding']) && $row['seeding'] === 'yes') : ?>
                            <span class="badge bg-success">seeding</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($row['start_time'])))) ?></td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($row['upload_time'])))) ?></td>
                    <td>
                        <?php if (($row['hnr'] ?? '') === 'yes') : ?>
                            <span class="text-danger">yes</span>
                        <?php else : ?>
                            <span class="text-muted">no</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e((string) ($row['hitrunwarn'] ?? 'no')) ?></td>
                    <?php if ($mode === 'hnr' || $mode === 'pending') : ?>
                        <td>
                            <input type="checkbox" name="ids[]" value="<?= (int) $row['sid'] ?>">
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <!-- === /Snatch table === -->

<?php if ($mode === 'hnr' || $mode === 'pending') : ?>
    <div class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Clear Selected HnR')) ?></button>
    </div>
</form>
<!-- === /Bulk-clear form === -->
<?php endif; ?>

<?= $pager ?>

<?php
block_end();
theme_admin_footer();