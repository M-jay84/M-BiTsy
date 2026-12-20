<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * User snatch history – tabs: HnR / Completed / Seeded / All
 */

use Backend\Libs\Auth;
use Backend\Libs\Helpers\SnatchedHelper;

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Target user + mode
// ------------------------------------------------------------------
$uid  = (int) (router_param(0, 0) ?: Auth::id());
$mode = (string) (router_param(1, 'myhnr'));

// Non-staff may only view their own history
if (!Auth::isStaff() && $uid !== (int) Auth::id()) {
    redirect('home', __('No Permission'), 'info');
}

$allowed = ['myhnr', 'mycomplete', 'myseeded', 'user'];
if (!in_array($mode, $allowed, true)) {
    $mode = 'myhnr';
}

// ------------------------------------------------------------------
// Fetch data via helper
// ------------------------------------------------------------------
$snatched  = SnatchedHelper::join($mode, $uid);
$count     = (int) ($snatched['count'] ?? 0);
$pager     = $snatched['pager'] ?? '';
$rows      = $snatched['stmt'] ?? [];
$seedLimit = SnatchedHelper::seedLimit();

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('My Snatch'));
block_begin(__('My Snatch'));
render_flash();
?>

<!-- === Mode tabs === -->
<div class="mb-3 text-center">
    <a class="ttbtn<?= $mode === 'myhnr' ? ' active' : '' ?>"
       href="<?= e(url('snatch/view/' . $uid . '/myhnr')) ?>">
        <?= e(__('Hit & Run')) ?>
    </a>
    <a class="ttbtn<?= $mode === 'mycomplete' ? ' active' : '' ?>"
       href="<?= e(url('snatch/view/' . $uid . '/mycomplete')) ?>">
        <?= e(__('Completed')) ?>
    </a>
    <a class="ttbtn<?= $mode === 'myseeded' ? ' active' : '' ?>"
       href="<?= e(url('snatch/view/' . $uid . '/myseeded')) ?>">
        <?= e(__('Seeded Enough')) ?>
    </a>
    <a class="ttbtn<?= $mode === 'user' ? ' active' : '' ?>"
       href="<?= e(url('snatch/view/' . $uid . '/user')) ?>">
        <?= e(__('All History')) ?>
    </a>
</div>
<!-- === /Mode tabs === -->

<!-- === Summary + trade link === -->
<div class="text-center mb-2">
    <?= e(__('We Have X Snatch', $count)) ?>
    <?php if ($mode === 'myhnr' && $count > 0) : ?>
        &mdash; <a href="<?= e(url('snatch/trade')) ?>"><?= e(__('Trade')) ?></a>
    <?php endif; ?>
</div><br>
<!-- === /Summary + trade link === -->

<!-- === Snatch history table === -->
<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(__('Torrent')) ?></th>
                <th><?= e(__('Uploaded')) ?></th>
                <th><?= e(__('Downloaded')) ?></th>
                <th><?= e(__('Seed Time')) ?></th>
                <th><?= e(__('Started')) ?></th>
                <th><?= e(__('Status')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php if ($rows === []) : ?>
            <tr>
                <td colspan="6" class="text-center"><?= e(__('Nothing Found')) ?></td>
            </tr>
        <?php else : ?>
            <?php foreach ($rows as $row) :
                $secs = (int) ($row['last_time'] ?? 0);
                $seedFmt = sprintf(
                    '%02d:%02d:%02d',
                    intdiv($secs, 3600),
                    intdiv($secs % 3600, 60),
                    $secs % 60
                );

                $status = [];
                if (($row['completed'] ?? '') === '1') {
                    $status[] = '<span class="text-success">completed</span>';
                } else {
                    $status[] = '<span class="text-muted">incomplete</span>';
                }
                if (($row['hnr'] ?? '') === 'yes' && ($row['done'] ?? '') === 'no') {
                    $status[] = '<span class="text-danger">HnR</span>';
                }
                if ($secs >= $seedLimit && ($row['completed'] ?? '') === '1') {
                    $status[] = '<span class="text-info">seeded</span>';
                }
                if (!empty($row['seeding']) && $row['seeding'] === 'yes') {
                    $status[] = '<span class="badge bg-success">seeding now</span>';
                }
                ?>
                <tr>
                    <td>
                        <a href="<?= e(url('torrent/view/' . (int) $row['tid'])) ?>">
                            <?= e(CutName((string) $row['name'], 40)) ?>
                        </a>
                    </td>
                    <td><span class="text-success"><?= mksize((int) $row['upload']) ?></span></td>
                    <td><span class="text-danger"><?= mksize((int) $row['download']) ?></span></td>
                    <td><?= e($seedFmt) ?></td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($row['start_time'])))) ?></td>
                    <td><?= implode(' · ', $status) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<!-- === /Snatch history table === -->

<?= $pager ?>

<?php
block_end();
theme_footer();