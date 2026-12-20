<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Public torrent browse / advanced search.
 *
 * Supports keyword, category checkboxes, parent category,
 * dead/active, freeleech, external, language, and sort order.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\TableHelper;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('authorise/login', __('No Permission'), 'warning');
}

if (($currentUser->view_torrents ?? '') !== 'yes' && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('home', __('No Torrent View'), 'warning');
}

// ------------------------------------------------------------------
// Parameters
// ------------------------------------------------------------------
$keyword      = trim((string) get('keyword', ''));
$cat          = (int) get('cat', 0);
$parentCat    = trim((string) get('parent_cat', ''));
$incldead     = (int) get('incldead', 0);
$freeleech    = (int) get('freeleech', 0);
$inclexternal = (int) get('inclexternal', 0);
$language     = (int) get('language', 0);
$sort         = (string) get('sort', 'id');
$order        = strtolower((string) get('order', 'desc')) === 'asc' ? 'ASC' : 'DESC';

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

// Single category (legacy ?cat=)
if ($cat > 0) {
    $where[]    = 'torrents.category = ?';
    $params[]   = $cat;
    $url['cat'] = $cat;
}

// Parent category
if ($parentCat !== '' && $parentCat !== '0') {
    $where[]           = 'categories.parent_cat = ?';
    $params[]          = $parentCat;
    $url['parent_cat'] = $parentCat;
}

// Category checkboxes (c123=1)
$selectedCats = [];
$catRows      = DB::run('SELECT id FROM categories')->fetchAll(PDO::FETCH_COLUMN);

foreach ($catRows as $cid) {
    $cid = (int) $cid;

    if (isset($_GET['c' . $cid])) {
        $selectedCats[]  = $cid;
        $url['c' . $cid] = 1;
    }
}

if ($selectedCats !== []) {
    $placeholders = implode(',', array_fill(0, count($selectedCats), '?'));
    $where[]      = "torrents.category IN ($placeholders)";
    $params       = array_merge($params, $selectedCats);
}

// Dead / active filter
if ($incldead === 2) {
    $where[]         = "torrents.visible = 'no'";
    $url['incldead'] = 2;
} elseif ($incldead === 1) {
    $url['incldead'] = 1; // include both
} else {
    $where[] = "torrents.visible = 'yes'";
}

// Freeleech filter
if ($freeleech === 1) {
    $where[]          = 'torrents.freeleech = 0';
    $url['freeleech'] = 1;
} elseif ($freeleech === 2) {
    $where[]          = 'torrents.freeleech = 1';
    $url['freeleech'] = 2;
}

// External / local filter
if (!empty(CONFIG['ALLOWEXTERNAL'])) {
    if ($inclexternal === 1) {
        $where[]             = "torrents.external = 'no'";
        $url['inclexternal'] = 1;
    } elseif ($inclexternal === 2) {
        $where[]             = "torrents.external = 'yes'";
        $url['inclexternal'] = 2;
    }
}

// Language
if ($language > 0) {
    $where[]         = 'torrents.torrentlang = ?';
    $params[]        = $language;
    $url['language'] = $language;
}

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

$baseUrl = url('torrents/browse') . ($url !== [] ? '?' . http_build_query($url) . '&' : '?');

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

$categories = DB::run(
    'SELECT id, name, parent_cat FROM categories ORDER BY parent_cat ASC, sort_index ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$languages = DB::run(
    'SELECT id, name FROM torrentlang ORDER BY sort_index, id'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View helpers
// ------------------------------------------------------------------
theme_header(__('Browse Torrents'));
block_begin(__('Browse Torrents'));
render_flash();

// Group categories by parent for the checkbox list
$grouped = [];

foreach ($categories as $c) {
    $parent = trim((string) ($c['parent_cat'] ?? ''));

    if ($parent === '') {
        $parent = __('Other');
    }

    $grouped[$parent][] = $c;
}

// Automatically open advanced search when any advanced filter is active
$showAdvanced = (
    $selectedCats !== [] ||
    $incldead !== 0 ||
    $freeleech !== 0 ||
    $inclexternal !== 0 ||
    $language !== 0
);
?>

<!-- ==========================================================
     BROWSE SEARCH
=========================================================== -->
<div class="border-box rounded p-3 mb-3">

    <form method="get" action="<?= e(url('torrents/browse')) ?>">

        <!-- === Keyword search === -->
        <div class="text-center mb-3">
            <input type="text"
                   name="keyword"
                   class="form-control mx-auto"
                   placeholder="<?= e(__('Search')) ?>"
                   value="<?= e($keyword) ?>">
        </div>
        <!-- === /Keyword search === -->

        <!-- === Parent category navigation === -->
        <div class="text-center mb-3">
            <?php
            $parentLinks = array_keys($grouped);
            $lastParent  = count($parentLinks) - 1;
            ?>

            <?php foreach ($parentLinks as $i => $parent) : ?>
                <a href="<?= e(url('torrents/browse?' . http_build_query([
                    'parent_cat' => $parent
                ]))) ?>">
                    <?= e($parent) ?>
                </a>

                <?php if ($i !== $lastParent) : ?>
                    <span class="mx-1">|</span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <!-- === /Parent category navigation === -->

        <!-- Preserve parent category across form submits -->
        <?php if ($parentCat !== '') : ?>
            <input type="hidden"
                   name="parent_cat"
                   value="<?= e($parentCat) ?>">
        <?php endif; ?>

        <!-- ==================================================
             MORE SEARCH (advanced filters)
        =================================================== -->
        <details class="mb-3" <?= $showAdvanced ? 'open' : '' ?>>

            <summary class="text-center">
                <?= e(__('More Search')) ?>:
            </summary>

            <div class="border-box mt-3">

                <!-- === Category checkboxes (grouped by parent) === -->
                <?php foreach ($grouped as $parent => $cats) : ?>
                    <div class="mb-2">
                        <strong><?= e($parent) ?>:</strong>

                        <?php foreach ($cats as $c) :
                            $cid = (int) $c['id'];
                            $checked = in_array($cid, $selectedCats, true) || $cat === $cid;
                        ?>
                            <label class="mr-2">
                                <input type="checkbox"
                                       name="c<?= $cid ?>"
                                       value="1"
                                    <?= $checked ? 'checked' : '' ?>>
                                <?= e($c['name'] ?? '') ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
                <!-- === /Category checkboxes === -->

                <hr>

                <!-- === Advanced filter dropdowns === -->
                <div class="form-row">

                    <!-- Dead / Active -->
                    <div class="col-md-3 mb-2">
                        <select name="incldead" class="form-control">
                            <option value="0">
                                <?= e(__('Active Transfers')) ?>
                            </option>
                            <option value="1" <?= $incldead === 1 ? 'selected' : '' ?>>
                                <?= e(__('Include Dead')) ?>
                            </option>
                            <option value="2" <?= $incldead === 2 ? 'selected' : '' ?>>
                                <?= e(__('Only Dead')) ?>
                            </option>
                        </select>
                    </div>

                    <!-- Freeleech -->
                    <div class="col-md-3 mb-2">
                        <select name="freeleech" class="form-control">
                            <option value="0">
                                <?= e(__('All')) ?>
                            </option>
                            <option value="1" <?= $freeleech === 1 ? 'selected' : '' ?>>
                                <?= e(__('Not Freeleech')) ?>
                            </option>
                            <option value="2" <?= $freeleech === 2 ? 'selected' : '' ?>>
                                <?= e(__('Only Freeleech')) ?>
                            </option>
                        </select>
                    </div>

                    <!-- External / Local -->
                    <?php if (!empty(CONFIG['ALLOWEXTERNAL'])) : ?>
                        <div class="col-md-3 mb-2">
                            <select name="inclexternal" class="form-control">
                                <option value="0">
                                    <?= e(__('Local External')) ?>
                                </option>
                                <option value="1" <?= $inclexternal === 1 ? 'selected' : '' ?>>
                                    <?= e(__('Local Only')) ?>
                                </option>
                                <option value="2" <?= $inclexternal === 2 ? 'selected' : '' ?>>
                                    <?= e(__('External Only')) ?>
                                </option>
                            </select>
                        </div>
                    <?php endif; ?>

                    <!-- Language -->
                    <div class="col-md-3 mb-2">
                        <select name="language" class="form-control">
                            <option value="0">
                                <?= e(__('Language')) ?>
                            </option>
                            <?php foreach ($languages as $lang) : ?>
                                <option value="<?= (int) $lang['id'] ?>"
                                    <?= $language === (int) $lang['id'] ? 'selected' : '' ?>>
                                    <?= e($lang['name'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>
                <!-- === /Advanced filter dropdowns === -->

            </div>

        </details>
        <!-- === /More Search === -->

        <!-- === Search / Reset buttons === -->
        <div class="text-center mt-3">
            <a href="<?= e(url('torrents/browse')) ?>" class="ttbtn">
                <?= e(__('Reset')) ?>
            </a>
            <button type="submit" class="ttbtn">
                <?= e(__('Search')) ?>
            </button>
        </div>
        <!-- === /Search / Reset buttons === -->

    </form>

</div>
<!-- === /BROWSE SEARCH === -->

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

<!-- === Torrent table === -->
<?php
TableHelper::torrentTable($torrents);
echo $pager;
// === /Torrent table ===

block_end();
theme_footer();