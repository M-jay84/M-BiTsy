<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: last 5 visible torrents (cached ~15 minutes).
 *
 * Cache key: sql.latestuploadsblock
 * TTL: 900 seconds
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

block_begin(__('New Torrents'));

$cache    = new Cache();
$expire   = 900;
$cacheKey = 'sql.latestuploadsblock';

$rows = $cache->get($cacheKey);

// Cache miss → query and store.
if ($rows === false) {
    $rows = DB::run(
        'SELECT id, name, size, seeders, leechers
         FROM torrents
         WHERE banned = ? AND visible = ?
         ORDER BY id DESC
         LIMIT 5',
        ['no', 'yes']
    )->fetchAll(PDO::FETCH_ASSOC);

    $cache->set($cacheKey, $rows, $expire);
}

if (!is_array($rows) || $rows === []) {
    echo '<p class="text-center">' . e(__('Nothing Found')) . '</p>';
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
        <span><?= e(__('Size')) ?>: <?= e(mksize((int) ($row['size'] ?? 0))) ?></span><br>
        <?php
    }
}

block_end();