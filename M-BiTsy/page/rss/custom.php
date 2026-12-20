<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Custom RSS feed builder form.
 *
 * Lets the user pick categories, optional owner filter,
 * and whether to include dead torrents.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Access check
// ------------------------------------------------------------------
if (($currentUser->view_torrents ?? '') !== 'yes' && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('home', __('No Torrent View'), 'info');
}

// ------------------------------------------------------------------
// Categories for the checkbox list
// ------------------------------------------------------------------
$categories = DB::run(
    'SELECT id, name, parent_cat FROM categories ORDER BY parent_cat ASC, sort_index ASC'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Make RSS Feed'));
block_begin(__('Make RSS Feed'));
render_flash();
?>

<!-- === Custom RSS form === -->
<form method="post" action="<?= e(url('rss/submit')) ?>" class="rss-form">
    <?= csrf_field() ?>

    <!-- === Categories === -->
    <div class="rss-section">
        <h3><?= e(__('Categories')) ?></h3>
        <p class="muted"><?= e(__('Cats Leave Blank All')) ?></p>

        <div class="border-box">
            <?php foreach ($categories as $row) :
                $label = trim(($row['parent_cat'] ?? '') . ' - ' . ($row['name'] ?? ''), ' -');
                ?>
                <label class="rss-cat">
                    <input type="checkbox" name="cats[]" value="<?= (int) $row['id'] ?>">
                    <?= e($label) ?>
                </label>
            <?php endforeach; ?>
        </div>
    </div>
    <!-- === /Categories === -->

    <!-- === Options === -->
    <div class="rss-section">
        <h3><?= e(__('Options')) ?></h3>

        <label>
            <?= e(__('User ID')) ?>
            <input type="number" name="user" value="0" min="0" style="width:120px">
        </label>

        <br><br>

        <label>
            <input type="checkbox" name="incldead" value="1">
            <?= e(__('Include Dead')) ?>
        </label>
    </div>
    <!-- === /Options === -->

    <div class="text-center" style="margin-top:20px">
        <button type="submit" class="ttbtn"><?= e(__('Get Link')) ?></button>
    </div>
</form>
<!-- === /Custom RSS form === -->

<br>

<!-- === Notes === -->
<div class="text-center muted">
    <ul style="display:inline-block;text-align:left">
        <li><?= e(__('RSS Validated Note')) ?></li>
        <li><?= e(__('RSS Latest 50 Note')) ?></li>
    </ul>
</div>
<!-- === /Notes === -->

<?php
block_end();
theme_footer();