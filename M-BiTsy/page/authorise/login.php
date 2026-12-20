<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Login form view.
 *
 * Shows the login form and links to signup / recover / contact.
 * Redirects already-authenticated users away.
 */

use Backend\Libs\Auth;

if (Auth::check()) {
    redirect('home', __('Already Logged'), 'info');
}

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Login'));
block_begin(__('Login'));
render_flash();
?>

<?php if (!empty(CONFIG['MEMBERSONLY'])) : ?>
    <p class="text-center"><b><?= e(__('Members Only')) ?></b></p>
<?php endif; ?>

<!-- === Login form === -->
<form method="post" action="<?= e(url('authorise/takelogin')) ?>">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="username"><?= e(__('Username')) ?></label>
        <input
            type="text"
            name="username"
            id="username"
            class="form-control"
            placeholder="<?= e(__('Username')) ?>"
            required
            autocomplete="username"
        >
    </div>

    <div class="form-group">
        <label for="password"><?= e(__('Password')) ?></label>
        <input
            type="password"
            name="password"
            id="password"
            class="form-control"
            placeholder="<?= e(__('Password')) ?>"
            required
            autocomplete="current-password"
        >
    </div>

    <div class="form-group text-center">
        <label>
            <input type="checkbox" name="remember" value="1">
            <?= e(__('Remember Me')) ?>
        </label>
    </div>

    <?= captcha_html() ?>

    <div class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Login')) ?></button>
        <p class="text-center"><i><?= e(__('Cookies')) ?></i></p>
    </div><br>

    <div class="p-2 text-center">
        <a href="<?= e(url('authorise/signup')) ?>"><?= e(__('Signup')) ?></a> |
        <a href="<?= e(url('recover/view')) ?>"><?= e(__('Recover')) ?></a> |
        <a href="<?= e(url('contact/view')) ?>"><?= e(__('Contact Us')) ?></a>
    </div>
</form>
<!-- === /Login form === -->

<?php
block_end();
theme_footer();