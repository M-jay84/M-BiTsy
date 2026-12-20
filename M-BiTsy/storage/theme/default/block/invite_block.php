<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: remaining invites + invite / invite-tree links.
 *
 * Shown when:
 *   - INVITEONLY or ENABLEINVITES is on, and
 *   - the visitor is logged in.
 *
 * Early returns keep the sidebar clean when invites are disabled.
 */

use Backend\Libs\Auth;

// Invites system off entirely → nothing to show.
if (
    empty(CONFIG['INVITEONLY'])
    && empty(CONFIG['ENABLEINVITES'])
) {
    return;
}

// Guests cannot use invites.
if (!Auth::check()) {
    return;
}

$user     = Auth::user();
$invites  = (int) ($user->invites ?? 0);   // remaining invite slots
$invitees = (int) ($user->invitees ?? 0);  // people this user has invited

block_begin(__('Invites'));
?>
<div class="text-center">
    <div class="mb-2">
        <?= e(__('You have %d invites', $invites)) ?>
    </div>

    <div class="d-flex justify-content-center gap-2 flex-wrap">
        <?php if ($invites > 0) : ?>
            <a href="<?= e(url('invite/home')) ?>" class="btn btn-sm ttbtn">
                <?= e(__('Invite')) ?>
            </a>
        <?php endif; ?>

        <?php if ($invitees > 0) : ?>
            <a href="<?= e(url('invite/tree/' . Auth::id())) ?>" class="btn btn-sm ttbtn">
                <?= e(__('Invited')) ?>
            </a>
        <?php endif; ?>
    </div>
</div>
<?php
block_end();