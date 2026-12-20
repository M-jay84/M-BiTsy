<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Compose a new private message.
 *
 * Route: /message/create/{prefillUserId?}
 */

use Backend\Libs\Auth;

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$prefillId = (int) router_param(0, 0);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Compose'));
block_begin(__('Compose'));
render_flash();
?>

<!-- === Mailbox navigation === -->
<p class="text-center mb-3">
    <a href="<?= e(url('message/mailbox/inbox')) ?>" class="ttbtn"><?= e(__('Inbox')) ?></a>
    <a href="<?= e(url('message/mailbox/outbox')) ?>" class="ttbtn"><?= e(__('Outbox')) ?></a>
    <a href="<?= e(url('message/create')) ?>" class="ttbtn active"><?= e(__('Compose')) ?></a>
</p>
<!-- === /Mailbox navigation === -->

<!-- === Compose form === -->
<form method="post" action="<?= e(url('message/submit')) ?>" name="form">
    <?= csrf_field() ?>
    <input type="hidden" name="Update" value="create">
    <input type="hidden" name="history" value="0">

    <div class="border-box rounded p-4">
        <div class="form-group mb-3">
            <label for="search-box"><?= e(__('To')) ?></label>
            <?php if ($prefillId > 0) : ?>
                <input type="hidden" name="receiver" value="<?= $prefillId ?>">
                <div class="form-control-plaintext"><?= coloredname($prefillId) ?></div>
            <?php else : ?>
                <input
                    type="text"
                    name="receiver"
                    id="search-box"
                    class="form-control"
                    autocomplete="off"
                    placeholder="<?= e(__('Username')) ?>"
                    required
                >
                <div id="suggesstion-box"></div>
            <?php endif; ?>
        </div>

        <div class="form-group mb-3">
            <label for="subject"><?= e(__('Subject')) ?></label>
            <input
                type="text"
                name="subject"
                id="subject"
                class="form-control"
                required
                minlength="3"
            >
        </div>

        <?php textbbcode('form', 'body'); ?>

        <div class="form-check mt-3 mb-3">
            <input class="form-check-input" type="checkbox"
                   name="save" value="1" id="saveCopy" checked>
            <label class="form-check-label" for="saveCopy">
                <?= e(__('Save Copy')) ?>
            </label>
        </div>

        <div class="text-center">
            <button type="submit" class="ttbtn"><?= e(__('Send')) ?></button>
        </div>
    </div>
</form>
<!-- === /Compose form === -->

<?php
block_end();
theme_footer();