<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Purge selected block cache keys (staff only).
 */

use Backend\Libs\Auth;
use Backend\Libs\Cache;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'warning');
}

$cache = new Cache();

// Keys that are safe / useful to purge from the admin panel
$keys = [
    'sql.latestuploadsblock',
    'sql.mostactivetorrents_block',
    'sql.newestmember_block',
    'sql.usersonline_block',
    'sql.stats_block',
];

$deleted = [];
$failed  = [];

foreach ($keys as $key) {
    if ($cache->delete($key)) {
        $deleted[] = $key;
    } else {
        $failed[] = $key;
    }
}

if ($failed !== []) {
    redirect(
        'admin/admincp',
        __('Cache purge incomplete') . ': ' . implode(', ', $failed),
        'warning'
    );
}

redirect(
    'admin/admincp',
    __('Purge Completed') . ' (' . count($deleted) . ')',
    'success'
);