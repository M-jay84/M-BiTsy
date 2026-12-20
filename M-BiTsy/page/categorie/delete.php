<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a category (staff only).
 *
 * Two-step process:
 *  1. Show a form asking for a target category ID so torrents can be moved.
 *  2. When confirmed (/sure), reassign torrents and delete the category.
 *
 * Route: /categorie/delete/{id}/{sure?}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Route params
// ------------------------------------------------------------------
$id   = (int) router_param(0, 0);
$sure = (string) router_param(1, '');

if ($id < 1) {
    redirect('categorie/view', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Step 1 – Confirmation form
// ------------------------------------------------------------------
if ($sure !== 'sure') {
    theme_admin_header(__('Categories'));
    block_begin(__('Categories'));
    theme_admin_panel();
    render_flash();
    ?>

    <!-- === Move torrents + confirm delete form === -->
    <form method="post" action="<?= e(url("categorie/delete/{$id}/sure")) ?>">
        <?= csrf_field() ?>

        <div class="tt_blockcenter rounded">
            <p>
                <b><?= e(__('New Cat ID')) ?></b><br>
                <?= e(__('Move Torrents Then Delete')) ?>
            </p>

            <div class="form-group">
                <label for="newcat"><?= e(__('New Cat ID')) ?></label>
                <input
                    type="number"
                    name="newcat"
                    id="newcat"
                    class="form-control"
                    min="1"
                    required
                    placeholder="<?= e(__('New Cat ID')) ?>"
                >
            </div>

            <p class="text-center">
                <button type="submit" class="btn btn-sm ttbtn">
                    <?= e(__('Submit')) ?>
                </button>
            </p>
        </div>
    </form>
    <!-- === /Move torrents + confirm delete form === -->

    <?php
    block_end();
    theme_admin_footer();
    return;
}

// ------------------------------------------------------------------
// Step 2 – Confirmed deletion
// ------------------------------------------------------------------
if (!is_post() || !csrf_verify()) {
    redirect('categorie/view', __('Invalid Request'), 'info');
}

$newCatId = input_int('newcat', 0);

if ($newCatId < 1) {
    redirect('categorie/view', __('Missing Form Data'), 'info');
}

// Prevent moving torrents onto the same category being deleted
if ($newCatId === $id) {
    redirect(
        'categorie/delete/' . $id,
        __('Invalid Request'),
        'info'
    );
}

// Reassign torrents, then remove the category
DB::run(
    'UPDATE torrents SET category = ? WHERE category = ?',
    [$newCatId, $id]
);

DB::run(
    'DELETE FROM categories WHERE id = ?',
    [$id]
);

redirect('categorie/view', __('Delete Complete'), 'success');