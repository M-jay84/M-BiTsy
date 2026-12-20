<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: members active in the last 15 minutes (cached 2 min).
 *
 * Cache key: sql.usersonline_block
 * TTL: 120 seconds
 * Filter: enabled, confirmed, privacy != strong, last_access within 900 s.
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

block_begin(__('Users Online'));

$cache    = new Cache();
$expires  = 120;
$cacheKey = 'sql.usersonline_block';

$rows = $cache->get($cacheKey);

if ($rows === false) {
    $rows = DB::run(
        'SELECT id, username FROM users
         WHERE enabled = ?
           AND status = ?
           AND privacy != ?
           AND UNIX_TIMESTAMP(?) - UNIX_TIMESTAMP(last_access) <= ?',
        [
            'yes',
            'confirmed',
            'strong',
            date('Y-m-d H:i:s') ?? date('Y-m-d H:i:s'),
            900,
        ]
    )->fetchAll(PDO::FETCH_ASSOC);

    $cache->set($cacheKey, $rows, $expires);
}

if (!is_array($rows) || $rows === []) {
    echo '<p class="text-center">' . e(__('No Users Online')) . '</p>';
} else {
    $parts = [];

    foreach ($rows as $row) {
        $parts[] = '<b>' . coloredname((int) $row['id']) . '</b>';
    }

    echo implode(', ', $parts);
}

block_end();