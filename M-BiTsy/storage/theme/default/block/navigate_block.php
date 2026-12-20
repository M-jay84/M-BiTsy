<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: main navigation links for logged-in members.
 *
 * Guests (and guests on MEMBERSONLY) see nothing — the navbar covers them.
 *
 * Upload link is hidden when UPLOADERSONLY is on and the user’s level
 * is not in the staff/VIP list below.
 */

use Backend\Libs\Auth;

if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    return;
}

// Navigation is for members only in this block.
if (!Auth::check()) {
    return;
}

$user         = Auth::user();
$viewTorrents = (string) ($user->view_torrents ?? '');
$class        = (int) ($user->class ?? 0);

block_begin(__('Navigation'));
?>
<div class="p-2">
    <a href="<?= e(url()) ?>"><b><?= e(__('Home')) ?></b></a><br>
    <?php
    // Upload permission when UPLOADERSONLY is enabled.
    $canUploadLink = true;
    $viewLevels    = ['VIP', 'Moderator', 'Super Moderator', 'Administrator'];
    $allow         = in_array((string) ($user->level ?? ''), $viewLevels, true);

    if (!empty(CONFIG['UPLOADERSONLY']) && !$allow) {
        $canUploadLink = false;
    }

    // Torrent-related links (respect view_torrents).
    if ($viewTorrents === 'yes' || ($viewTorrents === 'no' && !empty(CONFIG['MEMBERSONLY']))) {
        if ($canUploadLink) {
            echo '<a href="' . e(url('upload/torrent')) . '"><b>' . e(__('Upload')) . '</b></a><br>';
        }

        echo '<a href="' . e(url('torrents/search')) . '"><b>' . e(__('Search')) . '</b></a><br>';
        echo '<a href="' . e(url('torrents/browse')) . '"><b>' . e(__('Browse')) . '</b></a><br>';
        echo '<a href="' . e(url('torrents/catalog')) . '"><b>' . e(__('Catalog')) . '</b></a><br>';
    }

    // Forums master switch.
    if (!empty(CONFIG['FORUMS'])) {
        echo '<a href="' . e(url('forum/view')) . '"><b>' . e(__('Forums')) . '</b></a><br>';
    }

    if (($user->view_users ?? '') === 'yes') {
        echo '<a href="' . e(url('users/members')) . '"><b>' . e(__('Members')) . '</b></a><br>';
    }
    ?>
    <a href="<?= e(url('request/view')) ?>"><b><?= e(__('Request')) ?></b></a><br>
    <a href="<?= e(url('bonus/view')) ?>"><b><?= e(__('Bonus')) ?></b></a><br>
    <a href="<?= e(url('topten/view')) ?>"><b><?= e(__('Top 10')) ?></b></a><br>
    <a href="<?= e(url('rule/view')) ?>"><b><?= e(__('Rules')) ?></b></a><br>
    <a href="<?= e(url('faq/view')) ?>"><b><?= e(__('Faqs')) ?></b></a>
</div>
<?php
block_end();