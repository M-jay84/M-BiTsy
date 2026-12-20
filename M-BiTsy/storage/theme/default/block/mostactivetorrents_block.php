<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: top 10 torrents by seeder+leecher activity (cached 10 min).
 *
 * Cache key: sql.mostactivetorrents_block
 * TTL: 600 seconds
 * Order: (seeders + leechers) DESC, then seeders DESC, then oldest first.
 *
 * Permission: view_torrents must not be 'no'.
 */

use Backend\Libs\Auth;
use Backend\Libs\Cache;
use Backend\Libs\DB;

if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    return;
}

$current_user = Auth::user();

if (($current_user->view_torrents ?? '') === 'no') {
    return;
}

block_begin(__('Most Active'));

$cache    = new Cache();
$expires  = 600;
$cacheKey = 'sql.mostactivetorrents_block';

$rows = $cache->get($cacheKey);

if ($rows === false) {
    $rows = DB::run(
        'SELECT id, name, seeders, leechers
         FROM torrents
         WHERE banned = ? AND visible = ?
         ORDER BY seeders + leechers DESC, seeders DESC, added ASC
         LIMIT 10',
        ['no', 'yes']
    )->fetchAll(PDO::FETCH_ASSOC);

    $cache->set($cacheKey, $rows, $expires);
}

if (!is_array($rows) || $rows === []) {
    echo '<p>' . e(__('Nothing Found')) . '</p>';
} else {
    foreach ($rows as $row) {
        $name  = (string) ($row['name'] ?? '');
        $short = e(CutName($name, 20));

        if (mb_strlen($name) > 20) {
            $short .= '…';
        }
        ?>
        <a href="<?= e(url('torrent/view/' . (int) $row['id'])) ?>" title="<?= e($name) ?>">
            <?= $short ?>
        </a><br>
        <span class="label label-success">S: <?= number_format((int) ($row['seeders'] ?? 0)) ?></span>
        <span class="label label-warning">L: <?= number_format((int) ($row['leechers'] ?? 0)) ?></span>
        <br>
        <?php
    }
}

block_end();