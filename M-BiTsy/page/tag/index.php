<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Browse torrents by tag name.
 *
 * Route: /tag/index/{name}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\TableHelper;

$currentUser = Auth::user();
$name        = (string) router_param(0, '');

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (($currentUser->view_torrents ?? '') !== 'yes' && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('home', __('No Torrent View'), 'info');
}

if ($name === '') {
    redirect('home', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Resolve tag → list of torrent IDs
// ------------------------------------------------------------------
// FETCH_COLUMN returns a flat list of torrent_id values.
$idList = DB::run(
    'SELECT torrent_id
     FROM torrenttag tt
     JOIN tags t ON t.id = tt.tag_id
     WHERE t.name = ?',
    [$name]
)->fetchAll(PDO::FETCH_COLUMN);

$idList = array_values(array_filter(array_map('intval', $idList)));

if ($idList === []) {
    redirect('home', __('Nothing Found'), 'info');
}

$placeholders = implode(',', array_fill(0, count($idList), '?'));

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(*) FROM torrents WHERE id IN ($placeholders)",
    $idList
)->fetchColumn();

[$pager, $limit] = pagination(
    25,
    $count,
    URLROOT . '/tag/' . rawurlencode($name) . '?'
);

// ------------------------------------------------------------------
// All available tags (for the filter bar)
// ------------------------------------------------------------------
$allTags = DB::run(
    'SELECT name FROM tags ORDER BY name ASC'
)->fetchAll(PDO::FETCH_COLUMN);

// ------------------------------------------------------------------
// Main torrent query
// ------------------------------------------------------------------
$tags = DB::run(
    "SELECT torrents.anon, torrents.seeders, torrents.tube,
            torrents.banned, torrents.poster, torrents.comments, torrents.leechers,
            torrents.info_hash, torrents.filename, torrents.nfo, torrents.last_action,
            torrents.numratings, torrents.name, torrents.tmdb,
            torrents.owner, torrents.save_as, torrents.descr, torrents.visible,
            torrents.size, torrents.added, torrents.views, torrents.hits,
            torrents.times_completed, torrents.id, torrents.type, torrents.external,
            torrents.image1, torrents.image2, torrents.announce, torrents.numfiles,
            torrents.freeleech, torrents.vip, torrents.category, torrents.sticky,
            torrents.announcelist, torrents.filelist,
            IF(torrents.numratings < 2, NULL, ROUND(torrents.ratingsum / torrents.numratings, 1)) AS rating,
            categories.name AS cat_name,
            torrentlang.name AS lang_name,
            torrentlang.image AS lang_image,
            categories.parent_cat AS cat_parent,
            users.username, users.privacy
     FROM torrents
     LEFT JOIN categories ON torrents.category = categories.id
     LEFT JOIN torrentlang ON torrents.torrentlang = torrentlang.id
     LEFT JOIN users ON torrents.owner = users.id
     WHERE torrents.id IN ($placeholders)
     ORDER BY torrents.added DESC
     $limit",
    $idList
)->fetchAll(PDO::FETCH_ASSOC);

if ($tags === []) {
    redirect('home', __('No Torrent Found'), 'info');
}

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Search'));
block_begin(__('Search'));
render_flash();
?>

<!-- === Back to browse link === -->
<div class="text-center mb-3">
    <a href="<?= e(url('torrents/browse')) ?>">
        <?= e(__('Browse Torrents')) ?>
    </a>
</div>
<!-- === /Back to browse link === -->

<?php if ($allTags !== []) : ?>
    <!-- === Tag filter bar === -->
    <div class="text-center mb-3">
        <?php foreach ($allTags as $tagName) : ?>
            <a href="<?= e(url('tag/index/' . rawurlencode($tagName))) ?>"
               class="btn btn-sm <?= $tagName === $name ? 'btn-primary' : 'btn-outline-secondary' ?> mb-1">
                <?= e($tagName) ?>
            </a> |
        <?php endforeach; ?>
    </div>
    <!-- === /Tag filter bar === -->
<?php endif; ?>

<!-- === Torrent table === -->
<?php
TableHelper::torrentTable($tags);
// === /Torrent table ===

block_end();
theme_footer();