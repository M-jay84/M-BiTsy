<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Public contact-staff form.
 *
 * Anyone can submit a message to staff.
 * Flood control and captcha are enforced on submit.
 */

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Contact Staff'));
block_begin(__('Contact Staff'));
render_flash();
?>

<!-- === Contact form === -->
<form method="post" action="<?= e(url('contact/submit')) ?>">
    <?= csrf_field() ?>

    <p class="text-center"><?= e(__('Leave Email')) ?></p>

    <div class="form-group">
        <label for="subject"><?= e(__('Subject')) ?></label>
        <input
            type="text"
            name="subject"
            id="subject"
            class="form-control"
            minlength="5"
            maxlength="100"
            required
        >
    </div>

    <div class="form-group">
        <label for="msg"><?= e(__('Message')) ?></label>
        <textarea
            name="msg"
            id="msg"
            class="form-control"
            rows="12"
            minlength="10"
            required
        ></textarea>
    </div>

    <div class="text-center">
        <?= captcha_html() ?>
        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
    </div>
</form>
<!-- === /Contact form === -->

<?php
block_end();
theme_footer();