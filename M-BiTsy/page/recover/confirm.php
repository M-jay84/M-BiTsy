<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Password recovery – set new password form.
 *
 * Route: /recover/confirm/{id}/{secret}
 */

use Backend\Libs\Auth;

// Already logged in? No need to recover
if (Auth::check()) {
    redirect('home', __('Already Logged'), 'info');
}

$id     = (int) router_param(0, 0);
$secret = (string) router_param(1, '');

// Secret must be exactly 20 characters
if ($id < 1 || strlen($secret) !== 20) {
    redirect('recover/view', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// View – new password form
// ------------------------------------------------------------------
theme_header(__('Recover'));
block_begin(__('Recover'));
render_flash();
?>

<!-- === New password form === -->
<form method="post" action="<?= e(url("recover/confirmok/{$id}/{$secret}")) ?>">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="password"><?= e(__('New Password')) ?></label>
        <input
            type="password"
            name="password"
            id="password"
            class="form-control"
            placeholder="<?= e(__('New Password')) ?>"
            required
            autocomplete="new-password"
        >
    </div>

    <div class="form-group">
        <label for="password1"><?= e(__('Repeat')) ?></label>
        <input
            type="password"
            name="password1"
            id="password1"
            class="form-control"
            placeholder="<?= e(__('Repeat')) ?>"
            required
            autocomplete="new-password"
        >
    </div><br>

    <div class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
    </div>
</form>
<!-- === /New password form === -->

<?php
block_end();
theme_footer();