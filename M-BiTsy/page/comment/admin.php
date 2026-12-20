<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff overview of all comments (torrent + news).
 *
 * Route: /comment/admin
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run('SELECT COUNT(id) FROM comments')->fetchColumn();

[$pager, $limit] = pagination(10, $count, URLROOT . '/comment/admin?');

// ------------------------------------------------------------------
// Fetch comments with related torrent / news / user info
// ------------------------------------------------------------------
$comments = DB::run(
    "SELECT c.id, c.text, c.user, c.torrent, c.news,
            t.name, n.title, u.username, c.added
     FROM comments c
     LEFT JOIN torrents t ON c.torrent = t.id
     LEFT JOIN news n ON c.news = n.id
     LEFT JOIN users u ON c.user = u.id
     ORDER BY c.added DESC
     $limit"
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Comment'));
block_begin(__('Comment'));
theme_admin_panel();
render_flash();

echo '<div class="rounded p-3">';

foreach ($comments as $row) {
    $title = $row['title'] ?: ($row['name'] ?? '');
    $body  = stripslashes(format_comment($row['text'] ?? ''));
    $meta  = '';

    if ((int) ($row['torrent'] ?? 0) > 0) {
        // Torrent comment
        $meta = e(__('Torrent')) . ': <a href="' . e(url('torrent/view/' . (int) $row['torrent'])) . '">' . e($title) . '</a> '
              . e(__('Posted')) . ' <b>' . e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) . '</b> '
              . e(__('By')) . ' <a href="' . e(url('profile/view/' . (int) $row['user'])) . '">' . coloredname((int) $row['user']) . '</a> '
              . '[ <a href="' . e(url('comment/delete/' . (int) $row['id'] . '/' . (int) $row['torrent'] . '/torrent')) . '">' . e(__('Delete')) . '</a> ]';
    } elseif ((int) ($row['news'] ?? 0) > 0) {
        // News comment
        $meta = e(__('News')) . ': <a href="' . e(url('comment/view/' . (int) $row['news'] . '/news')) . '">' . e($title) . '</a> '
              . e(__('Posted')) . ' <b>' . e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) . '</b> '
              . e(__('By')) . ' <a href="' . e(url('profile/view/' . (int) $row['user'])) . '">' . coloredname((int) $row['user']) . '</a> '
              . '[ <a href="' . e(url('comment/delete/' . (int) $row['id'] . '/' . (int) $row['news'] . '/news')) . '">' . e(__('Delete')) . '</a> ]';
    } else {
        $meta = e(__('Other'));
    }

    echo "<div class='border-box text-center'>$meta<br>";
    echo "$body</div>";
}

echo '</div>' . $pager;

block_end();
theme_admin_footer();