<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Simplified torrent search by keyword and parent category.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\TableHelper;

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
// Parameters
// ------------------------------------------------------------------
$keyword   = trim((string) get('keyword', ''));
$parentCat = trim((string) get('parent_cat', ''));
$sort      = (string) get('sort', 'id');
$order     = strtolower((string) get('order', 'desc')) === 'asc' ? 'ASC' : 'DESC';

$allowedSort = ['id', 'name', 'comments', 'size', 'times_completed', 'seeders', 'leechers', 'category'];

if (!in_array($sort, $allowedSort, true)) {
    $sort = 'id';
}

// ------------------------------------------------------------------
// Build WHERE + URL params
// ------------------------------------------------------------------
$where  = [];
$params = [];
$url    = [];

// Keyword (space-separated OR search)
if ($keyword !== '') {
    $keys = preg_split('/\s+/', $keyword) ?: [];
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
    }

    $url['keyword'] = $keyword;
}

// Parent category filter
if ($parentCat !== '' && $parentCat !== '0') {
    $where[]           = 'categories.parent_cat = ?';
    $params[]          = $parentCat;
    $url['parent_cat'] = $parentCat;
}

// Always hide non-visible torrents
$where[]  = "torrents.visible = 'yes'";
$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

// ------------------------------------------------------------------
// Pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(*)
     FROM torrents
     LEFT JOIN categories ON torrents.category = categories.id
     $whereSql",
    $params
)->fetchColumn();

$baseUrl = url('torrents/search') . ($url !== [] ? '?' . http_build_query($url) . '&' : '?');

[$pager, $limit] = pagination(25, $count, $baseUrl);

// ------------------------------------------------------------------
// Main query
// ------------------------------------------------------------------
$torrents = DB::run(
    "SELECT torrents.*,
            categories.name AS cat_name,
            categories.parent_cat AS cat_parent,
            categories.image AS cat_pic,
            users.username, users.privacy,
            IF(torrents.numratings < 2, NULL, ROUND(torrents.ratingsum / torrents.numratings, 1)) AS rating
     FROM torrents
     LEFT JOIN categories ON torrents.category = categories.id
     LEFT JOIN users ON torrents.owner = users.id
     $whereSql
     ORDER BY torrents.sticky DESC, torrents.{$sort} {$order}
     $limit",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

// Distinct parent categories for the filter links
$parentCats = DB::run(
    "SELECT DISTINCT parent_cat
     FROM categories
     WHERE parent_cat IS NOT NULL AND parent_cat != ''
     ORDER BY parent_cat ASC"
)->fetchAll(PDO::FETCH_COLUMN);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Search Torrents'));
block_begin(__('Search Torrents'));
render_flash();
?>

<!-- === Search form === -->
<div class="border-box rounded p-3 mb-3">
    <form method="get" action="<?= e(url('torrents/search')) ?>">
        <!-- Keyword -->
        <div class="text-center mb-3">
            <input type="text" name="keyword" class="form-control"
                   style="max-width:400px;margin:0 auto;"
                   placeholder="<?= e(__('Search')) ?>"
                   value="<?= e($keyword) ?>">
        </div>

        <!-- Parent category links -->
        <div class="text-center mb-3" style="font-size:1.05em;">
            <?php
            $links = [];

            foreach ($parentCats as $pc) {
                $pc     = (string) $pc;
                $active = ($parentCat === $pc)
                    ? ' style="font-weight:bold;text-decoration:underline;"'
                    : '';
                $href = url(
                    'torrents/search?parent_cat=' . rawurlencode($pc)
                    . ($keyword !== '' ? '&keyword=' . rawurlencode($keyword) : '')
                );
                $links[] = '<a href="' . e($href) . '"' . $active . '>' . e($pc) . '</a>';
            }

            echo implode(' &nbsp;|&nbsp; ', $links);
            ?>
        </div>

        <!-- Buttons -->
        <div class="text-center mt-3">
            <a href="<?= e(url('torrents/search')) ?>" class="ttbtn"><?= e(__('Reset')) ?></a>
            <button type="submit" class="ttbtn"><?= e(__('Search')) ?></button>
        </div>
    </form>
</div>
<!-- === /Search form === -->

<!-- === Sort controls === -->
<div class="text-end p-2 mb-2">
    <?= e(__('Sort By')) ?>:
    <select class="form-control" style="display:inline-block;width:auto;"
            onchange="location='<?= e($baseUrl) ?>sort='+this.value+'&order=<?= strtolower($order) ?>'">
        <?php
        $sortOpts = [
            'id'              => __('Added'),
            'name'            => __('Name'),
            'comments'        => __('Comments'),
            'size'            => __('Size'),
            'times_completed' => __('Completed'),
            'seeders'         => __('Seeders'),
            'leechers'        => __('Leechers'),
        ];
        foreach ($sortOpts as $val => $langKey) : ?>
            <option value="<?= $val ?>" <?= $sort === $val ? 'selected' : '' ?>>
                <?= e(__($langKey)) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select class="form-control" style="display:inline-block;width:auto;"
            onchange="location='<?= e($baseUrl) ?>sort=<?= e($sort) ?>&order='+this.value">
        <option value="asc"  <?= $order === 'ASC'  ? 'selected' : '' ?>><?= e(__('Ascend')) ?></option>
        <option value="desc" <?= $order === 'DESC' ? 'selected' : '' ?>><?= e(__('Descend')) ?></option>
    </select>
</div>
<!-- === /Sort controls === -->

<!-- === Results table === -->
<?php
TableHelper::torrentTable($torrents);
echo $pager;
// === /Results table ===

block_end();
theme_footer();