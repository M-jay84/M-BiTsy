<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: quick torrent search (keyword + category + dead/external filters).
 *
 * Submits GET to torrents/browse so results share the main browse page.
 * Current query values are pre-filled when the visitor is already browsing.
 *
 * Guests on MEMBERSONLY sites are skipped.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    return;
}

$categories = DB::run(
    'SELECT id, name, parent_cat
     FROM categories
     ORDER BY parent_cat ASC, name ASC'
)->fetchAll(PDO::FETCH_ASSOC) ?: [];

// Prefer helper get() when available; fall back to $_GET.
$selectedCat  = (int) (function_exists('get') ? get('cat', 0) : ($_GET['cat'] ?? 0));
$search       = (string) (function_exists('get') ? get('keyword', get('search', '')) : ($_GET['keyword'] ?? $_GET['search'] ?? ''));
$incldead     = (string) (function_exists('get') ? get('incldead', '0') : ($_GET['incldead'] ?? '0'));
$inclexternal = (string) (function_exists('get') ? get('inclexternal', '0') : ($_GET['inclexternal'] ?? '0'));

block_begin(__('Search'));
?>
<form method="get" action="<?= e(url('torrents/browse')) ?>">
    <input
        type="text"
        name="keyword"
        class="form-control"
        style="width:95%"
        value="<?= e($search) ?>"
        placeholder="<?= e(__('Search Placeholder')) ?>"
    ><br>

    <select name="cat" class="form-control" style="width:95%">
        <option value="0">(<?= e(__('All')) ?>)</option>
        <?php foreach ($categories as $cat) : ?>
            <?php $cid = (int) ($cat['id'] ?? 0); ?>
            <option value="<?= $cid ?>"<?= $selectedCat === $cid ? ' selected' : '' ?>>
                <?= e((string) (($cat['parent_cat'] ?? '') . ' - ' . ($cat['name'] ?? ''))) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="incldead" class="form-select" style="width:95%">
        <option value="0"<?= $incldead === '0' ? ' selected' : '' ?>><?= e(__('Active')) ?></option>
        <option value="1"<?= $incldead === '1' ? ' selected' : '' ?>><?= e(__('Include Dead')) ?></option>
        <option value="2"<?= $incldead === '2' ? ' selected' : '' ?>><?= e(__('Only Dead')) ?></option>
    </select><br>

    <?php if (!empty(CONFIG['ALLOWEXTERNAL'])) : ?>
        <select name="inclexternal" class="form-select" style="width:95%">
            <option value="0"<?= $inclexternal === '0' ? ' selected' : '' ?>>
                <?= e(__('Local')) ?>/<?= e(__('External')) ?>
            </option>
            <option value="1"<?= $inclexternal === '1' ? ' selected' : '' ?>><?= e(__('Local Only')) ?></option>
            <option value="2"<?= $inclexternal === '2' ? ' selected' : '' ?>><?= e(__('External Only')) ?></option>
        </select><br>
    <?php endif; ?>

    <div class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Search')) ?></button>
    </div>
</form>
<?php
block_end();