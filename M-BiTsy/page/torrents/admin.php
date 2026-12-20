<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff torrent management list.
 *
 * Filters: all | dead | banned | free
 * Optional name search. Bulk delete via torrents/admindelete.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\TableHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

$type   = (string) router_param(0, '');
$search = trim((string) get('search', ''));

// ------------------------------------------------------------------
// Build WHERE clause from filter type + search
// ------------------------------------------------------------------
$where  = [];
$params = [];

switch ($type) {
    case 'dead':
        $where[] = "torrents.banned = 'no' AND torrents.seeders < 1";
        break;

    case 'banned':
        $where[] = "torrents.banned = 'yes'";
        break;

    case 'free':
        $where[] = 'torrents.freeleech = 1';
        break;

    default:
        $type = '';
        break;
}

if ($search !== '') {
    $where[]  = 'torrents.name LIKE ?';
    $params[] = '%' . $search . '%';
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(*) FROM torrents $whereSql",
    $params
)->fetchColumn();

$baseUrl = url('torrents/admin' . ($type !== '' ? '/' . $type : ''))
         . ($search !== '' ? '?search=' . rawurlencode($search) . '&' : '?');

[$pager, $limit] = pagination(25, $count, $baseUrl);

// ------------------------------------------------------------------
// Main query
// ------------------------------------------------------------------
$torrents = DB::run(
    "SELECT torrents.*,
            IF(torrents.numratings < 2, NULL, ROUND(torrents.ratingsum / torrents.numratings, 1)) AS rating,
            categories.name AS cat_name,
            categories.image AS cat_pic,
            categories.parent_cat AS cat_parent,
            torrentlang.name AS lang_name,
            torrentlang.image AS lang_image,
            users.username,
            users.privacy
     FROM torrents
     LEFT JOIN categories ON torrents.category = categories.id
     LEFT JOIN torrentlang ON torrents.torrentlang = torrentlang.id
     LEFT JOIN users ON torrents.owner = users.id
     $whereSql
     ORDER BY torrents.sticky DESC, torrents.added DESC
     $limit",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Torrents'));
block_begin(__('Torrents'));
theme_admin_panel();
render_flash();
?>

<!-- === Search form === -->
<form method="get" action="<?= e(url('torrents/admin' . ($type !== '' ? '/' . $type : ''))) ?>" class="mb-3">
    <p class="text-center">
        <input type="text" name="search" value="<?= e($search) ?>"
               class="form-control" style="display:inline-block;width:260px;"
               placeholder="<?= e(__('Search')) ?>">
        <button type="submit" class="ttbtn"><?= e(__('Search')) ?></button>
    </p>
</form>
<!-- === /Search form === -->

<!-- === Filter tabs === -->
<p class="text-center mb-3">
    <a href="<?= e(url('torrents/admin')) ?>"
       class="ttbtn <?= $type === '' ? 'ttbtnactive' : '' ?>">
        <?= e(__('All')) ?>
    </a>
    <a href="<?= e(url('torrents/admin/dead')) ?>"
       class="ttbtn <?= $type === 'dead' ? 'ttbtnactive' : '' ?>">
        <?= e(__('Dead')) ?>
    </a>
    <a href="<?= e(url('torrents/admin/banned')) ?>"
       class="ttbtn <?= $type === 'banned' ? 'ttbtnactive' : '' ?>">
        <?= e(__('Banned')) ?>
    </a>
    <a href="<?= e(url('torrents/admin/free')) ?>"
       class="ttbtn <?= $type === 'free' ? 'ttbtnactive' : '' ?>">
        <?= e(__('Freeleech')) ?>
    </a>
</p>
<!-- === /Filter tabs === -->

<!-- === Result count === -->
<p class="text-center text-muted mb-3">
    <?= e(__('Total')) ?>: <strong><?= $count ?></strong>
    <?php if ($type !== '') : ?> — <?= e(ucfirst($type)) ?><?php endif; ?>
</p>
<!-- === /Result count === -->

<!-- === Bulk-delete form + torrent table === -->
<form method="post" action="<?= e(url('torrents/admindelete')) ?>">
    <?= csrf_field() ?>

    <?php TableHelper::torrentTable($torrents, 'category,name,dl,magnet,uploader,size,completed,seeders,leechers,health,external,added,admin'); ?>

    <div class="text-center mt-3">
        <button type="submit" class="ttbtn ttbtn-danger">
            <?= e(__('Delete Selected')) ?>
        </button>
    </div>
</form>
<!-- === /Bulk-delete form === -->

<?= $pager ?>

<?php
block_end();
theme_admin_footer();