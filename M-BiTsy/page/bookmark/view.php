<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * List a user's torrent bookmarks.
 *
 * Users can only view their own list unless they are staff.
 * Supports bulk delete via checkbox form.
 *
 * Route: /bookmark/view/{userId?}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\TableHelper;

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Resolve target user (default = current user)
// ------------------------------------------------------------------
$currentUser = Auth::user();
$id          = (int) router_param(0, 0);

if ($id < 1) {
    $id = (int) $currentUser->id;
}

// Non-staff may only view their own bookmarks
if (!Auth::isStaff() && $id !== (int) $currentUser->id) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(*) FROM bookmarks WHERE userid = ? AND type = 'torrent'",
    [$id]
)->fetchColumn();

[$pager, $limit] = pagination(25, $count, url('bookmark/view/' . $id . '?'));

// ------------------------------------------------------------------
// Fetch bookmarked torrents
// ------------------------------------------------------------------
$rows = DB::run(
    "SELECT torrents.*,
            bookmarks.id AS bookmarkid,
            categories.name AS cat_name,
            categories.parent_cat AS cat_parent,
            categories.image AS cat_pic,
            users.username, users.privacy,
            IF(torrents.numratings < 2, NULL, ROUND(torrents.ratingsum / torrents.numratings, 1)) AS rating
     FROM bookmarks
     INNER JOIN torrents ON torrents.id = bookmarks.targetid
     LEFT JOIN categories ON torrents.category = categories.id
     LEFT JOIN users ON torrents.owner = users.id
     WHERE bookmarks.userid = ?
       AND bookmarks.type = 'torrent'
     ORDER BY torrents.added DESC
     $limit",
    [$id]
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Bookmarks'));
block_begin(__('Bookmarks'));
render_flash();
?>

<p class="text-center"><?= sprintf(__('Bookmark Message'), $count) ?></p><br>

<!-- === Bookmarks list + bulk delete === -->
<form id="bookmark" method="post" action="<?= e(url('bookmark/action')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="mode" value="delete">

    <?php TableHelper::torrentTable($rows, 'category,name,dl,magnet,uploader,size,completed,seeders,leechers,health,external,added,admin'); ?>

    <p class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Delete')) ?></button>
    </p>
</form>
<!-- === /Bookmarks list + bulk delete === -->

<?= $pager ?>

<?php
block_end();
theme_footer();