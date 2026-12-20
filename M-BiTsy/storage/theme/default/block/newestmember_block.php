<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: five newest confirmed members (privacy != strong), cached 10 min.
 *
 * Cache key: sql.newestmember_block
 * TTL: 600 seconds
 *
 * Permission: view_users must not be 'no'.
 */

use Backend\Libs\Auth;
use Backend\Libs\Cache;
use Backend\Libs\DB;

if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    return;
}

$current_user = Auth::user();

if (($current_user->view_users ?? '') === 'no') {
    return;
}

block_begin(__('New Members'));

$cache    = new Cache();
$expire   = 600;
$cacheKey = 'sql.newestmember_block';

$rows = $cache->get($cacheKey);

if ($rows === false) {
    $rows = DB::run(
        'SELECT id, username FROM users
         WHERE enabled = ? AND status = ? AND privacy != ?
         ORDER BY id DESC
         LIMIT 5',
        ['yes', 'confirmed', 'strong']
    )->fetchAll(PDO::FETCH_ASSOC);

    $cache->set($cacheKey, $rows, $expire);
}

if (!is_array($rows) || $rows === []) {
    echo '<p class="text-center">' . e(__('Nothing Found')) . '</p>';
} else {
    echo '<div>';

    foreach ($rows as $row) {
        echo '<a href="' . e(url('profile/view/' . (int) $row['id'])) . '">'
           . coloredname((int) $row['id'])
           . '</a> ';
    }

    echo '</div>';
}

block_end();