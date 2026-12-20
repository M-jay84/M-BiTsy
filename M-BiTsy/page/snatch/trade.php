<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * HnR trade page – clear hit-and-runs with bonus points or upload credit.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\SnatchedHelper;

$currentUser = Auth::user();

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$uid = (int) $currentUser->id;

// ------------------------------------------------------------------
// Load active HnRs for this user
// ------------------------------------------------------------------
$rows = DB::run(
    "SELECT s.sid, s.tid, s.upload, s.download, s.last_time, s.hitrunwarn,
            t.name, t.size,
            u.uploaded, u.seedbonus
     FROM snatched s
     INNER JOIN users u ON u.id = s.uid
     INNER JOIN torrents t ON t.id = s.tid
     WHERE s.uid = ?
       AND s.hnr = 'yes'
       AND s.done = 'no'
     ORDER BY s.start_time DESC",
    [$uid]
)->fetchAll(PDO::FETCH_ASSOC);

$seedLimit = SnatchedHelper::seedLimit();

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Trade'));
block_begin(__('Hit & Run Trade'));
render_flash();
?>

<!-- === Help text === -->
<p class="text-center">
    <?= e(__('HNR Trade Help', (int) ($seedLimit / 3600))) ?>
    <br>
    <small class="text-muted">
        <?= e(__('Bonus cost: 10 points per 500 MB · Upload cost: full torrent size')) ?>
    </small>
</p><br>
<!-- === /Help text === -->

<?php if ($rows === []) : ?>
    <div class="text-center p-3"><?= e(__('No active Hit & Runs')) ?></div>
<?php else : ?>
<!-- === Trade table === -->
<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(__('Torrent Name')) ?></th>
                <th><?= e(__('Uploaded')) ?></th>
                <th><?= e(__('Downloaded')) ?></th>
                <th><?= e(__('Seed Time')) ?></th>
                <th><?= e(__('Size')) ?></th>
                <th><?= e(__('Remove Bonus')) ?></th>
                <th><?= e(__('Remove Upload')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row) :
            $size       = (int) ($row['size'] ?? 0);
            $bonusCost  = SnatchedHelper::hnrBonusCost($size);
            $userBonus  = (int) $row['seedbonus'];
            $userUpload = (int) $row['uploaded'];
            $secs       = (int) $row['last_time'];
            $seedFmt    = sprintf('%02d:%02d:%02d', intdiv($secs, 3600), intdiv($secs % 3600, 60), $secs % 60);
            ?>
            <tr>
                <td>
                    <a href="<?= e(url('torrent/view/' . (int) $row['tid'])) ?>">
                        <b><?= e(CutName((string) $row['name'], 40)) ?></b>
                    </a>
                    <?php if (($row['hitrunwarn'] ?? '') === 'yes') : ?>
                        <span class="badge bg-danger">warned</span>
                    <?php elseif (($row['hitrunwarn'] ?? '') === 'pending') : ?>
                        <span class="badge bg-warning text-dark">pending</span>
                    <?php endif; ?>
                </td>
                <td><span class="text-success"><?= mksize((int) $row['upload']) ?></span></td>
                <td><span class="text-danger"><?= mksize((int) $row['download']) ?></span></td>
                <td><?= e($seedFmt) ?></td>
                <td><?= mksize($size) ?></td>

                <!-- === Clear via bonus === -->
                <td>
                    <form method="post" action="<?= e(url('snatch/tradeok')) ?>" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="torid" value="<?= (int) $row['tid'] ?>">
                        <?php if ($userBonus >= $bonusCost) : ?>
                            <button type="submit" class="ttbtn" name="requestpoints" value="1">
                                <?= e(__('Clear')) ?>
                            </button>
                            <br><small><?= e(__('Cost Bonus', $bonusCost)) ?></small>
                        <?php else : ?>
                            <small class="text-muted"><?= e(__('Not Enough Bonus')) ?> (<?= $bonusCost ?>)</small>
                        <?php endif; ?>
                    </form>
                </td>
                <!-- === /Clear via bonus === -->

                <!-- === Clear via upload credit === -->
                <td>
                    <form method="post" action="<?= e(url('snatch/tradeok')) ?>" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="torid" value="<?= (int) $row['tid'] ?>">
                        <?php if ($userUpload >= $size && $size > 0) : ?>
                            <button type="submit" class="ttbtn" name="requestupload" value="1">
                                <?= e(__('Clear')) ?>
                            </button>
                            <br><small><?= e(__('Cost Upload', mksize($size))) ?></small>
                        <?php else : ?>
                            <small class="text-muted"><?= e(__('Not Enough Upload')) ?></small>
                        <?php endif; ?>
                    </form>
                </td>
                <!-- === /Clear via upload credit === -->
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<!-- === /Trade table === -->
<?php endif; ?>

<?php
block_end();
theme_footer();