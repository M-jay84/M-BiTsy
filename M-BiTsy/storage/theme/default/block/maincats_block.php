<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: parent categories → browse links.
 *
 * Builds one link per distinct parent_cat from the categories table,
 * plus a "Browse All" entry at the top.
 *
 * Guests on MEMBERSONLY sites are skipped.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    return;
}

block_begin(__('Browse'));

// One row per parent category (icon taken from MIN(image) in that group).
$parents = DB::run(
    "SELECT parent_cat, MIN(image) AS image
     FROM categories
     WHERE parent_cat IS NOT NULL AND parent_cat != ''
     GROUP BY parent_cat
     ORDER BY parent_cat ASC"
)->fetchAll(PDO::FETCH_ASSOC);
?>
<ul class="side-cat-list">
    <li>
        <a href="<?= e(url('torrents/browse')) ?>">
            <?= e(__('Browse All')) ?>
        </a>
    </li>
    <?php foreach ($parents as $row) : ?>
        <li>
            <a href="<?= e(url('torrents/browse?parent_cat=' . rawurlencode((string) $row['parent_cat']))) ?>">
                <?php if (!empty($row['image'])) : ?>
                    <i class="fa <?= e((string) $row['image']) ?> tticon" aria-hidden="true"></i>
                <?php endif; ?>
                <?= e((string) $row['parent_cat']) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
<?php
block_end();