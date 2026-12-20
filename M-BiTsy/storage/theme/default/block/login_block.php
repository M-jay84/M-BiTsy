<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: member stats + account/staff links, or guest login form.
 *
 * Logged-in:
 *   avatar, download/upload, class, privacy, bonus, ratio, slots,
 *   Profile / Staff buttons.
 *
 * Guest (public site only):
 *   username/password form → authorise/takelogin
 *   Remember-me + captcha + signup/recover links.
 *
 * Guests on MEMBERSONLY sites see nothing here (login is the main page).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// -------------------------------------------------------------------------
// Logged-in member panel
// -------------------------------------------------------------------------
if (Auth::check()) {
    $user = Auth::user();
    $uid  = Auth::id();

    // Avatar (data URI when possible; fallback to default image).
    $defaultAvatar = url('storage/theme/default/images/misc/default_avatar.webp');
    $avatarFile    = (string) ($user->avatar ?? '');
    $avatar        = $avatarFile !== ''
        ? (data_uri(AVATAR_PATH . '/' . basename($avatarFile)) ?? $defaultAvatar)
        : $defaultAvatar;

    // Slots display: max allowed / currently leeching.
    $usedSlots = (int) DB::run(
        "SELECT COUNT(DISTINCT torrent) FROM peers WHERE userid = ? AND seeder = 'no'",
        [$uid]
    )->fetchColumn();

    $maxSlots = (int) ($user->maxslots ?? 0);
    $slots    = number_format($maxSlots) . '/' . number_format($usedSlots);

    $downloaded = (float) ($user->downloaded ?? 0);
    $uploaded   = (float) ($user->uploaded ?? 0);
    $userratio  = $downloaded > 0 ? number_format($uploaded / $downloaded, 1) : '---';
    $title      = (string) coloredname($uid);

    block_begin($title);
    ?>
    <div class="text-center mb-2">
        <img src="<?= e($avatar) ?>" alt="" class="rounded-circle scaleA">
    </div>

    <ul class="list-unstyled mb-3 user-stats">
        <li class="d-flex justify-content-between py-1">
            <span><?= e(__('Download')) ?></span>:&nbsp;
            <span><?= e(mksize((int) $downloaded)) ?></span>
        </li>
        <li class="d-flex justify-content-between py-1">
            <span><?= e(__('Upload')) ?></span>:&nbsp;
            <span><?= e(mksize((int) $uploaded)) ?></span>
        </li>
        <li class="d-flex justify-content-between py-1">
            <span><?= e(__('Class')) ?></span>:&nbsp;
            <span><?= e((string) ($user->level ?? '')) ?></span>
        </li>
        <li class="d-flex justify-content-between py-1">
            <span><?= e(__('Privacy')) ?></span>:&nbsp;
            <span><?= e(__((string) ($user->privacy ?? 'normal'))) ?></span>
        </li>
        <li class="d-flex justify-content-between py-1">
            <span><?= e(__('Bonus')) ?></span>:&nbsp;
            <span>
                <a href="<?= e(url('bonus/view')) ?>">
                    <?= e((string) ($user->seedbonus ?? '0')) ?>
                </a>
            </span>
        </li>
        <li class="d-flex justify-content-between py-1">
            <span><?= e(__('Ratio')) ?></span>:&nbsp;
            <span><?= get_ratio_color($userratio) ?></span>
        </li>
        <li class="d-flex justify-content-between py-1">
            <span><?= e(__('Slots')) ?></span>:&nbsp;
            <span><?= e($slots) ?></span>
        </li>
    </ul>

    <div class="text-center">
        <a href="<?= e(url('profile/view/' . $uid)) ?>" class="btn btn-sm ttbtn"><?= e(__('Profile')) ?></a>
        <?php if (($user->control_panel ?? '') === 'yes') : ?>
            <a href="<?= e(url('admin/admincp')) ?>" class="btn btn-sm ttbtn"><?= e(__('Staff')) ?></a>
        <?php else : ?>
            <a href="<?= e(url('authorise/logout')) ?>" class="btn btn-sm ttbtn"><?= e(__('Logout')) ?></a>
        <?php endif; ?>
    </div>
    <?php
    block_end();
    return;
}

// -------------------------------------------------------------------------
// Guest login form (public site only)
// -------------------------------------------------------------------------
if (!empty(CONFIG['MEMBERSONLY'])) {
    return;
}

block_begin(__('Login'));
?>
<div class="justify-content-md-center">
    <form method="post" action="<?= e(url('authorise/takelogin')) ?>">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>

        <b><?= e(__('Username')) ?>:</b>
        <input type="text" class="form-control" name="username" required autocomplete="username">

        <b><?= e(__('Password')) ?>:</b>
        <input type="password" class="form-control" name="password" required autocomplete="current-password">

        <div class="text-center">
            <input type="checkbox" name="remember" value="1">
            <?= e(__('Remember Me')) ?>
        </div>

        <div class="text-center">
            <?= function_exists('captcha_html') ? captcha_html() : '' ?>
            <button type="submit" class="btn btn-sm ttbtn"><?= e(__('Login')) ?></button>
        </div>

        <p class="text-center">
            [<a href="<?= e(url('authorise/signup')) ?>"><?= e(__('Signup')) ?></a>]
            /
            [<a href="<?= e(url('recover/view')) ?>"><?= e(__('Recover')) ?></a>]
        </p>
    </form>
</div>
<?php
block_end();