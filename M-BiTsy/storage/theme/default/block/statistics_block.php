<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: site statistics (cached 2 minutes).
 *
 * Cache key: sql.stats_block
 * TTL: 120 seconds
 *
 * Counts:
 *   torrents (total + today), seeders, leechers, peers,
 *   global upload/download, members, registrations today,
 *   online members (last 15 min), guests, comments, messages.
 *
 * Guests on MEMBERSONLY sites are skipped.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Cache;

if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    return;
}

$user = Auth::user();

// “Today” = last 24 hours from site clock.
$dateTime = date('Y-m-d H:i:s', (int) (time() ?? time()) - 86400);
$nowDate  = (string) (date('Y-m-d H:i:s') ?? date('Y-m-d H:i:s'));

$cache    = new Cache();
$expires  = 120;
$cacheKey = 'sql.stats_block';

$stats = $cache->get($cacheKey);

if ($stats === false) {
    $stats = [
        'ntor'            => (int) DB::run('SELECT COUNT(id) FROM torrents')->fetchColumn(),
        'todaytor'        => (int) DB::run(
            'SELECT COUNT(id) FROM torrents WHERE added >= ?',
            [$dateTime]
        )->fetchColumn(),
        'registered'      => (int) DB::run('SELECT COUNT(id) FROM users')->fetchColumn(),
        'ncomments'       => (int) DB::run('SELECT COUNT(id) FROM comments')->fetchColumn(),
        'nmessages'       => (int) DB::run('SELECT COUNT(id) FROM messages')->fetchColumn(),
        'totaltoday'      => (int) DB::run(
            'SELECT COUNT(id) FROM users WHERE last_access >= ?',
            [$dateTime]
        )->fetchColumn(),
        'regtoday'        => (int) DB::run(
            'SELECT COUNT(id) FROM users WHERE added >= ?',
            [$dateTime]
        )->fetchColumn(),
        'seeders'         => (int) DB::run("SELECT COUNT(id) FROM peers WHERE seeder = 'yes'")->fetchColumn(),
        'leechers'        => (int) DB::run("SELECT COUNT(id) FROM peers WHERE seeder = 'no'")->fetchColumn(),
        // Online = last_access within 15 minutes (900 s).
        'members'         => (int) DB::run(
            'SELECT COUNT(id) FROM users
             WHERE UNIX_TIMESTAMP(?) - UNIX_TIMESTAMP(last_access) < ?',
            [$nowDate, 900]
        )->fetchColumn(),
        'totaldownloaded' => (int) DB::run('SELECT COALESCE(SUM(downloaded),0) FROM users')->fetchColumn(),
        'totaluploaded'   => (int) DB::run('SELECT COALESCE(SUM(uploaded),0) FROM users')->fetchColumn(),
    ];

    $cache->set($cacheKey, $stats, $expires);
}

$ntor            = $stats['ntor'];
$todaytor        = $stats['todaytor'];
$registered      = $stats['registered'];
$ncomments       = $stats['ncomments'];
$nmessages       = $stats['nmessages'];
$totaltoday      = $stats['totaltoday'];
$regtoday        = $stats['regtoday'];
$seeders         = $stats['seeders'];
$leechers        = $stats['leechers'];
$members         = $stats['members'];
$totaldownloaded = $stats['totaldownloaded'];
$totaluploaded   = $stats['totaluploaded'];

$guests      = (int) (Auth::guestCount() ?? 0);
$totalonline = $members + $guests;
$localpeers  = $leechers + $seeders;

block_begin(__('Statistics'));
?>
<ul class="list-unstyled">
    <p><strong><?= e(__('Torrents')) ?></strong></p>
    <li><i class="fa fa-folder-open-o" aria-hidden="true"></i>
        <?= e(__('Tracking')) ?>: <strong><?= number_format($ntor) ?></strong></li>
    <li><i class="fa fa-calendar-o" aria-hidden="true"></i>
        <?= e(__('Todays Torrents')) ?>: <strong><?= number_format($todaytor) ?></strong></li>
    <li><i class="fa fa-refresh" aria-hidden="true"></i>
        <?= e(__('Seeders')) ?>: <strong><?= number_format($seeders) ?></strong></li>
    <li><i class="fa fa-arrow-circle-down" aria-hidden="true"></i>
        <?= e(__('Leechers')) ?>: <strong><?= number_format($leechers) ?></strong></li>
    <li><i class="fa fa-arrow-circle-up" aria-hidden="true"></i>
        <?= e(__('Peers')) ?>: <strong><?= number_format($localpeers) ?></strong></li>
    <li><i class="fa fa-download" aria-hidden="true"></i>
        <?= e(__('Downloaded')) ?>: <strong><?= e(mksize($totaldownloaded)) ?></strong></li>
    <li><i class="fa fa-upload" aria-hidden="true"></i>
        <?= e(__('Uploaded')) ?>: <strong><?= e(mksize($totaluploaded)) ?></strong></li>
    <hr><br>
    <p><strong><?= e(__('Members')) ?></strong></p>
    <li><?= e(__('We Have')) ?>: <strong><?= number_format($registered) ?></strong></li>
    <li><?= e(__('New Today')) ?>: <strong><?= number_format($regtoday) ?></strong></li>
    <li><?= e(__('Guest Today')) ?>: <strong><?= number_format($totaltoday) ?></strong></li>
    <hr><br>
    <p><strong><?= e(__('Online')) ?></strong></p>
    <li><?= e(__('Total Online')) ?>: <strong><?= number_format($totalonline) ?></strong></li>
    <li><?= e(__('Members')) ?>: <strong><?= number_format($members) ?></strong></li>
    <li><?= e(__('Guests Online')) ?>: <strong><?= number_format($guests) ?></strong></li>
    <li><?= e(__('Comments')) ?>: <strong><?= number_format($ncomments) ?></strong></li>
    <li><?= e(__('Messages')) ?>: <strong><?= number_format($nmessages) ?></strong></li>
</ul>
<?php
block_end();