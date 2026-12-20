<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Torrent upload form.
 *
 * Requires can_upload permission. Optionally restricted to uploaders only.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\TagsHelper;
use Backend\Libs\Helpers\TmdbHelper;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Permission checks
// ------------------------------------------------------------------
if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (($currentUser->can_upload ?? '') !== 'yes') {
    redirect('home', __('No Permission'), 'info');
}

if (!empty(CONFIG['UPLOADERSONLY']) && !Auth::isStaff()) {
    redirect('home', __('Upload Only For Uploaders'), 'info');
}

// ------------------------------------------------------------------
// Announce URLs (from config or fallback to local announce.php)
// ------------------------------------------------------------------
$announceUrls = array_filter(
    array_map('trim', explode(',', (string) (CONFIG['ANNOUNCELIST'] ?? '')))
);

if ($announceUrls === []) {
    $announceUrls = [rtrim(URLROOT, '/') . '/announce.php'];
}

// ------------------------------------------------------------------
// Categories & languages for the form dropdowns
// ------------------------------------------------------------------
$categories = DB::run(
    'SELECT id, name, parent_cat FROM categories ORDER BY parent_cat ASC, sort_index ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$languages = DB::run(
    'SELECT id, name FROM torrentlang ORDER BY sort_index, id'
)->fetchAll(PDO::FETCH_ASSOC);

theme_header(__('Upload'));
block_begin(__('Upload'));
render_flash();
?>

<!-- === Upload rules box === -->
<p class="border-box rounded text-center p-3">
    <b><?= e(__('Rule')) ?></b><br>
    <?= stripslashes((string) (CONFIG['UPLOADRULES'] ?? '')) ?>
</p>
<!-- === /Upload rules box === -->

<br>

<!-- === Upload form === -->
<div class="border-box rounded p-3">
    <form name="upload" enctype="multipart/form-data"
          action="<?= e(url('upload/submit')) ?>" method="post">
        <?= csrf_field() ?>

        <!-- === Announce URL(s) === -->
        <div class="text-center border-box" style="margin-bottom:16px">
            <b><?= e(__('Announce URL')) ?></b><br>
<?php foreach ($announceUrls as $url) : ?>
    <code><?= e($url) ?></code><br>
<?php endforeach; ?>
            <?php if (!empty(CONFIG['ALLOWEXTERNAL'])) : ?>
                <p><b><?= e(__('This Site Accepts External')) ?></b></p>
            <?php endif; ?>
        </div>
        <!-- === /Announce URL(s) === -->

        <!-- === Torrent file === -->
        <label for="torrent"><?= e(__('Torrent')) ?></label>
        <input type="file" name="torrent" id="torrent" accept=".torrent" required class="fullwidth">
        <!-- === /Torrent file === -->

        <br><br>

        <!-- === NFO file (optional) === -->
        <label for="nfo"><?= e(__('NFO')) ?></label>
        <input type="file" name="nfo" id="nfo" accept=".nfo" class="fullwidth">
        <!-- === /NFO file === -->

        <br><br>

        <!-- === Display name === -->
        <label for="name"><?= e(__('Name')) ?></label>
        <input type="text" name="name" id="name" class="fullwidth"
               placeholder="<?= e(__('Torrent Name')) ?>">
        <small><?= e(__('This Will Be Taken Torrent')) /* kept short; adjust value if needed */ ?></small><br><br>
        <!-- === /Display name === -->

        <?php
        // Optional TMDB lookup fields
        if (!empty(CONFIG['_TMDBswitch'])) {
            echo TmdbHelper::input();
        }
        ?>
        
        <?php if (!empty(CONFIG['YOU_TUBE'])) : ?>
            <!-- === YouTube trailer URL === -->
            <br>
            <label for="tube"><?= e(__('YouTube')) ?></label>
            <input type="text" name="tube" id="tube" class="fullwidth"
                   placeholder="<?= e(__('YouTube')) ?>">
            <!-- === /YouTube trailer URL === -->
        <?php endif; ?>

        <br><br>

        <!-- === Poster / screenshot images === -->
        <label for="image0"><?= e(__('Image')) ?> 1</label>
        <input type="file" name="image0" id="image0" accept="image/*" class="fullwidth">

        <br><br>

        <label for="image1"><?= e(__('Image')) ?> 2</label>
        <input type="file" name="image1" id="image1" accept="image/*" class="fullwidth">

        <p class="text-center muted">
            <?= e(__('Max File Size')) ?>:
            <?= e(mksize((int) (CONFIG['IMAGEMAXFILESIZE'] ?? 0))) ?><br>
            <?= e(__('Accepted Formats')) ?>:
            <?= e(implode(', ', array_unique((array) (CONFIG['ALLOWEDIMAGETYPES'] ?? [])))) ?>
        </p>
        <!-- === /Poster / screenshot images === -->

        <!-- === Category === -->
        <label for="type"><?= e(__('Category')) ?></label>
        <select name="type" id="type" class="fullwidth" required>
            <option value="0"><?= e(__('Category')) ?></option>
            <?php foreach ($categories as $row) : ?>
                <option value="<?= (int) $row['id'] ?>">
                    <?= e(trim(($row['parent_cat'] ?? '') . ': ' . ($row['name'] ?? ''), ': ')) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <!-- === /Category === -->

        <br><br>

        <!-- === Tags === -->
        <label><?= e(__('Choose Tag')) ?></label>
        <?php TagsHelper::render_tag_picker([]); ?>
        <!-- === /Tags === -->

        <br>

        <!-- === Language === -->
        <label for="language"><?= e(__('Language')) ?></label>
        <select name="language" id="language" class="form-control">
            <option value="0"><?= e(__('Language')) ?></option>
            <?php foreach ($languages as $lang) : ?>
                <option value="<?= (int) $lang['id'] ?>">
                    <?= e($lang['name'] ?? '') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <!-- === /Language === -->

        <?php 
        // Staff-only options (freeleech / VIP)
        $viewLevels = ['Moderator', 'Super Moderator', 'Administrator'];
        $allow = in_array($user->level ?? '', $viewLevels, true);
  
        if ($allow) : ?>
            <!-- === Staff options: Freeleech / VIP === -->
            <br>
            <label>
                <input type="checkbox" name="free" value="1">
                <?= e(__('Check Freeleech')) ?>
            </label>
            <br>
            <label>
                <input type="checkbox" name="vip" value="1">
                <?= e(__('VIP')) ?>
            </label>
            <!-- === /Staff options === -->
        <?php endif; ?>

        <?php if (!empty(CONFIG['ANONYMOUSUPLOAD'])) : ?>
            <!-- === Anonymous upload option === -->
            <br>
            <label>
                <input type="checkbox" name="anonycheck" value="yes">
                <?= e(__('Upload Anonymously')) ?>
            </label>
            <!-- === /Anonymous upload option === -->
        <?php endif; ?>

        <br><br>

        <!-- === Description (BBCode editor) === -->
        <p class="text-center"><b><?= e(__('Description')) ?></b></p>
        <?php textbbcode('upload', 'descr'); ?>
        <!-- === /Description === -->

        <p class="text-center" style="margin-top:16px">
            <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
        </p>
    </form>
</div>
<!-- === /Upload form === -->

<?php
block_end();
theme_footer();