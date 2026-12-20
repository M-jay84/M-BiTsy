<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Catalogue view – alphabetical / search grid of torrents.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (($currentUser->view_torrents ?? '') !== 'yes' && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('home', __('No Torrent View'), 'info');
}

// ------------------------------------------------------------------
// Filters: keyword search or single letter
// ------------------------------------------------------------------
$search = trim((string) get('search', ''));
$letter = strtolower(trim((string) get('letter', '')));

$where  = ["torrents.visible = 'yes'", "torrents.banned = 'no'"];
$params = [];
$url    = url('torrents/catalog') . '?';

if ($search !== '') {
    $keys = preg_split('/\s+/', $search) ?: [];
    $ors  = [];

    foreach ($keys as $k) {
        if ($k === '') {
            continue;
        }
        $ors[]    = 'torrents.name LIKE ?';
        $params[] = '%' . $k . '%';
    }

    if ($ors !== []) {
        $where[] = '(' . implode(' OR ', $ors) . ')';
        $url    .= 'search=' . rawurlencode($search) . '&';
    }
} elseif ($letter !== '' && preg_match('/^[a-z]$/', $letter)) {
    $where[]  = 'torrents.name LIKE ?';
    $params[] = $letter . '%';
    $url     .= 'letter=' . $letter . '&';
}

$sqlWhere = 'WHERE ' . implode(' AND ', $where);

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(*) FROM torrents $sqlWhere",
    $params
)->fetchColumn();

[$pager, $limit] = pagination(24, $count, $url);

// ------------------------------------------------------------------
// Main query (alphabetical)
// ------------------------------------------------------------------
$rows = DB::run(
    "SELECT torrents.*,
            categories.name AS cat_name,
            categories.parent_cat AS cat_parent,
            torrentlang.name AS lang_name,
            users.username, users.privacy
     FROM torrents
     LEFT JOIN categories ON torrents.category = categories.id
     LEFT JOIN torrentlang ON torrents.torrentlang = torrentlang.id
     LEFT JOIN users ON torrents.owner = users.id
     $sqlWhere
     ORDER BY torrents.name ASC
     $limit",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Catalogue'));
block_begin(__('Catalogue'));
render_flash();
?>

<!-- === Search form === -->
<form method="get" action="<?= e(url('torrents/catalog')) ?>" class="text-center border-box mb-3">
    <input type="text" name="search" class="form-control"
           style="display:inline-block;width:auto;max-width:260px"
           value="<?= e($search) ?>" placeholder="<?= e(__('Search Catalogue')) ?>">
    <button type="submit" class="ttbtn"><?= e(__('Search')) ?></button>
</form>
<!-- === /Search form === -->

<!-- === A–Z letter index === -->
<p class="text-center">
<?php for ($i = 97; $i <= 122; $i++) :
    $l = chr($i);
    $L = strtoupper($l);
    if ($letter === $l) : ?>
        <b style="color:#f87171"><?= $L ?></b>
    <?php else : ?>
        <a href="<?= e(url('torrents/catalog?letter=' . $l)) ?>"><b><?= $L ?></b></a>
    <?php endif;
endfor; ?>
</p>
<!-- === /A–Z letter index === -->

<?= $pager ?>

<!-- === Catalogue grid === -->
<div class="catalog-grid">
<?php foreach ($rows as $row) :
    $tid    = (int) $row['id'];
    $short  = CutName((string) $row['name'], 40);
    $isAnon = ($row['anon'] ?? '') === 'yes' || ($row['privacy'] ?? '') === 'strong';
    $own    = (int) ($currentUser->id ?? 0) === (int) ($row['owner'] ?? 0);
    $staff  = ($currentUser->edit_torrents ?? '') === 'yes';
    $image  = ($row['image1'] === '')
        ? url('storage/theme/default/images/misc/default_avatar.webp')
        : data_uri(IMAGE_PATH . '/' . $row['image1']);
    ?>
    <!-- === Catalogue card === -->
    <div class="catalog-card border-box">
        <div class="text-center">
            <a href="<?= e(url('torrent/view/' . $tid)) ?>">
                <b><?= e($short) ?></b>
            </a>
        </div>
        <div class="catalog-card-body">
            <img src="<?= e($image) ?>" alt="" class="catalog-poster">
            <div>
                <div>
                    <?= e(__('Added By')) ?>:
                    <?php if ($isAnon && !$own && !$staff) : ?>
                        <i><?= e(__('Anonymous')) ?></i>
                    <?php else : ?>
                        <?= coloredname((int) ($row['owner'] ?? 0)) ?>
                    <?php endif; ?>
                </div>
                <div><?= e(__('Category')) ?>: <?= e($row['cat_parent'] ?? '') ?></div>
                <div><?= e(__('Lang')) ?>: <?= e($row['lang_name'] ?: __('Unknown')) ?></div>
                <div><?= e(__('Size')) ?>: <?= mksize($row['size'] ?? 0) ?></div>
                <div><?= e(__('Seeders')) ?>: <?= (int) ($row['seeders'] ?? 0) ?></div>
                <div><?= e(__('Leechers')) ?>: <?= (int) ($row['leechers'] ?? 0) ?></div>
                <div>
                    <a href="<?= e(url('torrents/download/' . $tid)) ?>">
                        <?= e(__('Download')) ?>
                    </a>
                </div>
            </div>
        </div>
        <div class="text-center small">
            <?= format_comment(mb_strimwidth(strip_tags((string) ($row['descr'] ?? '')), 0, 80, '…')) ?>
        </div>
    </div>
    <!-- === /Catalogue card === -->
<?php endforeach; ?>
</div>
<!-- === /Catalogue grid === -->

<?= $pager ?>

<?php
block_end();
theme_footer();