<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Signup form view.
 *
 * Handles both free registration and invite-only registration.
 * When invite parameters are present they are validated against the database.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Ip;

if (Auth::check()) {
    redirect('home', __('Already Logged'), 'info');
}

if (!empty(CONFIG['IPCHECK'])) {
    Ip::checkIP();
}

// ------------------------------------------------------------------
// Optional invite parameters
// ------------------------------------------------------------------
$checkInvite = (int) router_param(0, 0);
$secret      = (string) router_param(1, '');

$hasInviteParams = ($checkInvite > 0 && strlen($secret) === 20);

if ($hasInviteParams) {
    // Validate the invite token
    $row = DB::run(
        'SELECT id FROM users WHERE id = ? AND secret = ?',
        [$checkInvite, $secret]
    )->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        redirect('home', __('Invite Only Not Found'), 'info');
    }
} else {
    // No invite parameters supplied
    if (!empty(CONFIG['INVITEONLY'])) {
        redirect('home', __('Invite Only Msg'), 'info');
    }
    // Free signup is allowed
}

// ------------------------------------------------------------------
// Load countries for the select list
// ------------------------------------------------------------------
$countries = DB::run(
    'SELECT id, name FROM countries ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Signup'));
block_begin(__('Signup'));
render_flash();
?>

<p class="text-center"><?= e(__('Cookies')) ?></p>

<!-- === Signup form === -->
<form method="post" action="<?= e(url('authorise/takesignup')) ?>">
    <?= csrf_field() ?>

    <?php if ($checkInvite !== 0) : ?>
        <input type="hidden" name="invite" value="<?= (int) $checkInvite ?>">
        <input type="hidden" name="secret" value="<?= e($secret) ?>">
    <?php endif; ?>

    <div class="form-group">
        <label for="wantusername"><?= e(__('Username')) ?></label>
        <input
            type="text"
            name="wantusername"
            id="wantusername"
            class="form-control"
            placeholder="<?= e(__('Username')) ?>"
            required
            autocomplete="username"
        >
    </div>

    <div class="form-group">
        <label for="wantpassword"><?= e(__('Password')) ?></label>
        <input
            type="password"
            name="wantpassword"
            id="wantpassword"
            class="form-control"
            placeholder="<?= e(__('Password')) ?>"
            required
            autocomplete="new-password"
        >
    </div>

    <div class="form-group">
        <label for="passagain"><?= e(__('Confirm')) ?></label>
        <input
            type="password"
            name="passagain"
            id="passagain"
            class="form-control"
            required
            autocomplete="new-password"
        >
    </div>

    <?php if ($checkInvite === 0) : ?>
        <div class="form-group">
            <label for="email"><?= e(__('Email')) ?></label>
            <input
                type="email"
                name="email"
                id="email"
                class="form-control"
                placeholder="<?= e(__('Email')) ?>"
                required
                autocomplete="email"
            >
        </div>
    <?php endif; ?>

    <div class="form-group">
        <label for="age"><?= e(__('Age')) ?></label>
        <input
            type="number"
            name="age"
            id="age"
            class="form-control"
            placeholder="<?= e(__('Age')) ?>"
            min="10"
            max="120"
            required
        >
    </div>

    <div class="form-group">
        <label for="country"><?= e(__('Country')) ?></label>
        <select name="country" id="country" class="form-control">
            <option value="0"><?= e(__('Country')) ?></option>
            <?php foreach ($countries as $c) : ?>
                <option value="<?= (int) $c['id'] ?>">
                    <?= e($c['name'] ?? '') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="gender"><?= e(__('Gender')) ?></label>
        <select name="gender" id="gender" class="form-control" required>
            <option value=""><?= e(__('Gender')) ?></option>
            <option value="Male"><?= e(__('Male')) ?></option>
            <option value="Female"><?= e(__('Female')) ?></option>
        </select>
    </div>

    <div class="form-group">
        <label for="client"><?= e(__('Pref Bittorrent Client')) ?></label>
        <input
            type="text"
            name="client"
            id="client"
            class="form-control"
            required
        >
    </div>

    <?= captcha_html() ?>

    <div class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Signup')) ?></button>
    </div>

    <div class="p-2 text-center">
        <a href="<?= e(url('authorise/login')) ?>"><?= e(__('Login')) ?></a> |
        <a href="<?= e(url('recover/view')) ?>"><?= e(__('Recover')) ?></a> |
        <a href="<?= e(url('contact/view')) ?>"><?= e(__('Contact Us')) ?></a>
    </div>
</form>
<!-- === /Signup form === -->

<?php
block_end();
theme_footer();