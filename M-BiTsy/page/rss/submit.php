<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Build a custom RSS feed URL from the form on rss/custom
 * and display it to the user.
 */

use Backend\Libs\Auth;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Access check
// ------------------------------------------------------------------
if (($currentUser->view_torrents ?? '') !== 'yes' && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('home', __('No Torrent View'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('rss/custom', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Build query parameters
// ------------------------------------------------------------------
$params = [];

if (!empty($currentUser->passkey)) {
    $params[] = 'passkey=' . rawurlencode((string) $currentUser->passkey);
}

$cats = $_POST['cats'] ?? [];

if (is_array($cats)) {
    $catList = array_values(array_filter(array_map('intval', $cats)));

    if ($catList !== []) {
        $params[] = 'cat=' . implode(',', $catList);
    }
}

if (!empty($_POST['incldead'])) {
    $params[] = 'incldead=1';
}

$userId = (int) ($_POST['user'] ?? 0);

if ($userId > 0) {
    $params[] = 'user=' . $userId;
}

$query = $params !== [] ? '?' . implode('&', $params) : '';
$link  = rtrim(URLROOT, '/') . '/rss/view' . $query;

// ------------------------------------------------------------------
// View – show the generated link
// ------------------------------------------------------------------
theme_header(__('RSS Feed Link'));
block_begin(__('RSS Feed Link'));
render_flash();
?>

<!-- === Generated feed link === -->
<div class="text-center" style="max-width:700px;margin:30px auto">
    <p><?= e(__('Your RSS Link')) ?>:</p>

    <input
        type="text"
        class="fullwidth"
        value="<?= e($link) ?>"
        readonly
        onclick="this.select();"
        style="padding:12px;font-size:1rem;margin:15px 0"
    >

    <p class="muted"><?= e(__('Copy Paste RSS')) ?></p>

    <br>
    <a href="<?= e($link) ?>" target="_blank" class="ttbtn"><?= e(__('Open Feed')) ?></a>
    <a href="<?= e(url('rss/custom')) ?>" class="ttbtn"><?= e(__('Create Another')) ?></a>
</div>
<!-- === /Generated feed link === -->

<?php
block_end();
theme_footer();