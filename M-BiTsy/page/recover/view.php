<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Password recovery – request form.
 *
 * Logged-in users are redirected away.
 */

use Backend\Libs\Auth;

// Already logged in? No need to recover
if (Auth::check()) {
    redirect('home', __('Already Logged'), 'info');
}

// ------------------------------------------------------------------
// View – recovery request form
// ------------------------------------------------------------------
theme_header(__('Recover'));
block_begin(__('Recover'));
render_flash();
?>

<!-- === Recovery request form === -->
<form method="post" action="<?= e(url('recover/submit')) ?>">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="email"><?= e(__('Email')) ?></label>
        <input
            type="email"
            name="email"
            id="email"
            class="form-control"
            placeholder="<?= e(__('Email')) ?>"
            required
        >
    </div>

    <?= captcha_html() ?>

    <div class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
    </div><br>

    <p class="text-center p-2">
        <a href="<?= e(url('authorise/login')) ?>"><?= e(__('Login')) ?></a> |
        <a href="<?= e(url('authorise/signup')) ?>"><?= e(__('Signup')) ?></a>
    </p>
</form>
<!-- === /Recovery request form === -->

<?php
block_end();
theme_footer();