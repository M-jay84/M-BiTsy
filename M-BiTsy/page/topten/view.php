<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Top-10 / top-N rankings page.
 *
 * Route: /topten/view/{limit}/{type}
 *
 * Types: active, snatch, country, uploaders, downloaders,
 *        fastest, bestsharer, worstshare
 *
 * Overview (no type) shows all categories with limit 10.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$limit = (int) router_param(0, 0);
$type  = (string) router_param(1, '');

$allowedLimits = [10, 50, 100, 200];

if (!in_array($limit, $allowedLimits, true)) {
    $limit = ($type === '') ? 10 : 50;
}

/**
 * Fetch ranking data for a given type and limit.
 */
function getTopData(string $type, int $limit): array
{
    // Limit is validated against an allow-list before this is called.
    $userSpeed = 'id AS userid, username, added, uploaded, downloaded,
                  uploaded / GREATEST(1, UNIX_TIMESTAMP(NOW()) - UNIX_TIMESTAMP(added)) AS upspeed,
                  downloaded / GREATEST(1, UNIX_TIMESTAMP(NOW()) - UNIX_TIMESTAMP(added)) AS downspeed';

    switch ($type) {
        case 'active':
            return DB::run(
                "SELECT t.*, (t.size * t.times_completed + COALESCE(SUM(p.downloaded), 0)) AS data
                 FROM torrents AS t
                 LEFT JOIN peers AS p ON t.id = p.torrent AND p.seeder = 'no'
                 GROUP BY t.id
                 ORDER BY seeders + leechers DESC, seeders DESC, added ASC
                 LIMIT {$limit}"
            )->fetchAll(PDO::FETCH_ASSOC);

        case 'snatch':
            return DB::run(
                "SELECT t.*, (t.size * t.times_completed + COALESCE(SUM(p.downloaded), 0)) AS data
                 FROM torrents AS t
                 LEFT JOIN peers AS p ON t.id = p.torrent AND p.seeder = 'no'
                 GROUP BY t.id
                 ORDER BY times_completed DESC
                 LIMIT {$limit}"
            )->fetchAll(PDO::FETCH_ASSOC);

        case 'country':
            return DB::run(
                "SELECT name, flagpic, COUNT(users.country) AS num
                 FROM countries
                 LEFT JOIN users ON users.country = countries.id
                 GROUP BY countries.id, name, flagpic
                 ORDER BY num DESC
                 LIMIT {$limit}"
            )->fetchAll(PDO::FETCH_ASSOC);

        case 'uploaders':
            return DB::run(
                "SELECT {$userSpeed} FROM users WHERE enabled = ? ORDER BY uploaded DESC LIMIT {$limit}",
                ['yes']
            )->fetchAll(PDO::FETCH_ASSOC);

        case 'downloaders':
            return DB::run(
                "SELECT {$userSpeed} FROM users WHERE enabled = ? ORDER BY downloaded DESC LIMIT {$limit}",
                ['yes']
            )->fetchAll(PDO::FETCH_ASSOC);

        case 'fastest':
            return DB::run(
                "SELECT {$userSpeed} FROM users WHERE enabled = ? ORDER BY downspeed DESC LIMIT {$limit}",
                ['yes']
            )->fetchAll(PDO::FETCH_ASSOC);

        case 'bestsharer':
            return DB::run(
                "SELECT {$userSpeed} FROM users
                 WHERE enabled = ? AND downloaded > 1073741824
                 ORDER BY uploaded / downloaded DESC
                 LIMIT {$limit}",
                ['yes']
            )->fetchAll(PDO::FETCH_ASSOC);

        case 'worstshare':
            return DB::run(
                "SELECT {$userSpeed} FROM users
                 WHERE enabled = ? AND downloaded > 1073741824
                 ORDER BY uploaded / downloaded ASC, downloaded DESC
                 LIMIT {$limit}",
                ['yes']
            )->fetchAll(PDO::FETCH_ASSOC);

        default:
            return [];
    }
}

$titles = [
    'active'      => __('Top Most Active'),
    'snatch'      => __('Top Most Snatched'),
    'country'     => __('Top Countries'),
    'uploaders'   => __('Top Uploaders'),
    'downloaders' => __('Top Downloaders'),
    'fastest'     => __('Top Fastest'),
    'bestsharer'  => __('Top Best Sharers'),
    'worstshare'  => __('Top Worst Sharers'),
];

theme_header(__('Top 10'));
block_begin(__('Top 10'));
render_flash();

// ------------------------------------------------------------------
// Single-type view
// ------------------------------------------------------------------
if ($type !== '' && isset($titles[$type])) {
    $rows = getTopData($type, $limit);
    ?>

    <!-- === Title + limit switcher === -->
    <div class="text-center mb-3">
        <h4><?= e($titles[$type]) ?></h4>

        <div class="mt-2">
            <?php foreach ([50, 100, 200] as $l) : ?>
                <a href="<?= e(url("topten/view/{$l}/{$type}")) ?>"
                   class="ttbtn <?= $limit === $l ? 'ttbtnactive' : '' ?>">
                    Top <?= $l ?>
                </a>
            <?php endforeach; ?>
            <a href="<?= e(url('topten/view')) ?>" class="ttbtn"><?= e(__('Back')) ?></a>
        </div>
    </div>
    <!-- === /Title + limit switcher === -->

    <div class="topten-card">
        <?php if (in_array($type, ['active', 'snatch'], true)) : ?>
            <!-- === Torrent ranking table === -->
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?= e(__('Name')) ?></th>
                            <th><?= e(__('Completed')) ?></th>
                            <th><?= e(__('Traffic')) ?></th>
                            <th>S</th>
                            <th>L</th>
                            <th>Total</th>
                            <th><?= e(__('Ratio')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $i => $a) :
                        $ratio = ((int) ($a['leechers'] ?? 0) > 0)
                            ? number_format((int) $a['seeders'] / (int) $a['leechers'], 1)
                            : '---';
                        ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <a href="<?= e(url('torrent/view/' . (int) $a['id'])) ?>">
                                    <b><?= e($a['name'] ?? '') ?></b>
                                </a>
                            </td>
                            <td><?= number_format((int) ($a['times_completed'] ?? 0)) ?></td>
                            <td><?= mksize($a['data'] ?? 0) ?></td>
                            <td><?= number_format((int) ($a['seeders'] ?? 0)) ?></td>
                            <td><?= number_format((int) ($a['leechers'] ?? 0)) ?></td>
                            <td><?= (int) ($a['seeders'] ?? 0) + (int) ($a['leechers'] ?? 0) ?></td>
                            <td><?= get_ratio_color($ratio) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <!-- === /Torrent ranking table === -->

        <?php elseif ($type === 'country') : ?>
            <!-- === Country ranking table === -->
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?= e(__('Flag')) ?></th>
                            <th><?= e(__('Country')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $i => $a) :
                        $flag = !empty($a['flagpic'])
                            ? url('storage/theme/default/images/languages/' . $a['flagpic'])
                            : url('storage/theme/default/images/languages/unknown.webp');
                        ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><img src="<?= e($flag) ?>" alt=""></td>
                            <td><b><?= e($a['name'] ?? __('Unknown')) ?></b></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <!-- === /Country ranking table === -->

        <?php else : ?>
            <!-- === User ranking table === -->
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?= e(__('User')) ?></th>
                            <th><?= e(__('Uploaded')) ?></th>
                            <th>UL/s</th>
                            <th><?= e(__('Downloaded')) ?></th>
                            <th>DL/s</th>
                            <th><?= e(__('Ratio')) ?></th>
                            <th><?= e(__('Joined')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $i => $a) :
                        $ratio = ((int) ($a['downloaded'] ?? 0) > 0)
                            ? number_format(($a['uploaded'] ?? 0) / $a['downloaded'], 1)
                            : '---';
                        ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <a href="<?= e(url('profile/view/' . (int) $a['userid'])) ?>">
                                    <?= coloredname((int) $a['userid']) ?>
                                </a>
                            </td>
                            <td><?= mksize($a['uploaded'] ?? 0) ?></td>
                            <td><?= mksize($a['upspeed'] ?? 0) ?>/s</td>
                            <td><?= mksize($a['downloaded'] ?? 0) ?></td>
                            <td><?= mksize($a['downspeed'] ?? 0) ?>/s</td>
                            <td><?= get_ratio_color($ratio) ?></td>
                            <td><?= e(date('d-M-Y', strtotime((string) ($a['added'] ?? 'now')))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <!-- === /User ranking table === -->
        <?php endif; ?>
    </div>

<?php
// ------------------------------------------------------------------
// Overview – all categories at limit 10
// ------------------------------------------------------------------
} else {
    ?>
    <!-- === Overview grid (all ranking types) === -->
    <div class="topten-grid">
        <?php foreach ($titles as $key => $title) :
            $rows = getTopData($key, 10);
            ?>
            <div class="topten-card">
                <div class="text-center mb-2">
                    <a href="<?= e(url("topten/view/50/{$key}")) ?>">
                        <strong><?= e($title) ?></strong>
                    </a>
                </div>

                <?php if (in_array($key, ['active', 'snatch'], true)) : ?>
                    <!-- Torrent mini-table -->
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th><?= e(__('Name')) ?></th>
                                    <th><?= e(__('Completed')) ?></th>
                                    <th><?= e(__('Traffic')) ?></th>
                                    <th>S</th>
                                    <th>L</th>
                                    <th><?= e(__('Total')) ?></th>
                                    <th><?= e(__('Ratio')) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $i => $a) :
                                $ratio = ((int) ($a['leechers'] ?? 0) > 0)
                                    ? number_format((int) $a['seeders'] / (int) $a['leechers'], 1)
                                    : '---';
                                ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td>
                                        <a href="<?= e(url('torrent/view/' . (int) $a['id'])) ?>">
                                            <b><?= e($a['name'] ?? '') ?></b>
                                        </a>
                                    </td>
                                    <td><?= number_format((int) ($a['times_completed'] ?? 0)) ?></td>
                                    <td><?= mksize($a['data'] ?? 0) ?></td>
                                    <td><?= number_format((int) ($a['seeders'] ?? 0)) ?></td>
                                    <td><?= number_format((int) ($a['leechers'] ?? 0)) ?></td>
                                    <td><?= (int) ($a['seeders'] ?? 0) + (int) ($a['leechers'] ?? 0) ?></td>
                                    <td><?= get_ratio_color($ratio) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php elseif ($key === 'country') : ?>
                    <!-- Country mini-table -->
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th><?= e(__('Flag')) ?></th>
                                    <th><?= e(__('Country')) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $i => $a) :
                                $flag = !empty($a['flagpic'])
                                    ? url('storage/theme/default/images/languages/' . $a['flagpic'])
                                    : url('storage/theme/default/images/languages/unknown.webp');
                                ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><img src="<?= e($flag) ?>" alt=""></td>
                                    <td><b><?= e($a['name'] ?? __('Unknown')) ?></b></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php else : ?>
                    <!-- User mini-table -->
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th><?= e(__('User')) ?></th>
                                    <th><?= e(__('Uploaded')) ?></th>
                                    <th>UL/s</th>
                                    <th><?= e(__('Downloaded')) ?></th>
                                    <th>DL/s</th>
                                    <th><?= e(__('Ratio')) ?></th>
                                    <th><?= e(__('Joined')) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $i => $a) :
                                $ratio = ((int) ($a['downloaded'] ?? 0) > 0)
                                    ? number_format(($a['uploaded'] ?? 0) / $a['downloaded'], 1)
                                    : '---';
                                ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td>
                                        <a href="<?= e(url('profile/view/' . (int) $a['userid'])) ?>">
                                            <?= coloredname((int) $a['userid']) ?>
                                        </a>
                                    </td>
                                    <td><?= mksize($a['uploaded'] ?? 0) ?></td>
                                    <td><?= mksize($a['upspeed'] ?? 0) ?>/s</td>
                                    <td><?= mksize($a['downloaded'] ?? 0) ?></td>
                                    <td><?= mksize($a['downspeed'] ?? 0) ?>/s</td>
                                    <td><?= get_ratio_color($ratio) ?></td>
                                    <td><?= e(date('d-M-Y', strtotime((string) ($a['added'] ?? 'now')))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <!-- === /Overview grid === -->
    <?php
}

block_end();
theme_footer();