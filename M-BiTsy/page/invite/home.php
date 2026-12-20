<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Invite form for members who still have invites left.
 *
 * Requires INVITEONLY or ENABLEINVITES, and available invite slots
 * under the site user limit.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (empty(CONFIG['INVITEONLY']) && empty(CONFIG['ENABLEINVITES'])) {
    redirect('home', __('Invites Disabled Msg'), 'info');
}

$user = Auth::user();

if ((int) ($user->invites ?? 0) === 0) {
    redirect('home', __('You Have No Invites Msg'), 'info');
}

// ------------------------------------------------------------------
// Site capacity check for invite-created accounts
// ------------------------------------------------------------------
$users = (int) DB::run(
    'SELECT COUNT(id) FROM users WHERE enabled = ?',
    ['yes']
)->fetchColumn();

$maxInviteUsers = (int) (CONFIG['MAXUSERSINVITE'] ?? 0);

if ($maxInviteUsers > 0 && $users >= $maxInviteUsers) {
    redirect(
        'home',
        sprintf(__('Site Full Limit Reached Msg'), number_format($maxInviteUsers)),
        'info'
    );
}

// ------------------------------------------------------------------
// View – invite form
// ------------------------------------------------------------------
theme_header(__('Invites'));
block_begin(__('Invites'));
render_flash();
?>

<!-- === Invite form === -->
<form method="post" action="<?= e(url('invite/submit')) ?>">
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

    <div class="form-group">
        <label for="mess"><?= e(__('Message')) ?></label>
        <textarea name="mess" id="mess" class="form-control" rows="7"></textarea>
    </div>

    <div class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Send An Invite')) ?></button>
    </div>
</form>
<!-- === /Invite form === -->

<?php
block_end();
theme_footer();