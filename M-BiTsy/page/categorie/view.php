<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Category management page (staff only).
 *
 * Lists all categories and provides an add/edit modal.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Load categories
// ------------------------------------------------------------------
$categories = DB::run(
    'SELECT * FROM categories ORDER BY parent_cat ASC, sort_index ASC'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Categories'));
block_begin(__('Categories'));
theme_admin_panel();
render_flash();
?>

<!-- === Add category button === -->
<p class="text-center">
    <a href="#" class="ttbtn" onclick="
        document.getElementById('id').value = '';
        document.getElementById('sort_index').value = '';
        document.getElementById('parent_cat').value = '';
        document.getElementById('name').value = '';
        document.getElementById('image').value = '';
        document.getElementById('addModal').classList.add('open');
        return false;
    "><?= e(__('Add')) ?></a>
</p><br>
<!-- === /Add category button === -->

<!-- === Categories table === -->
<div class="table-responsive p-2">
    <p class="text-center"><i><?= e(__('Cat Image Help')) ?></i></p><br>

    <table class="table">
        <thead>
            <tr>
                <th width="10"><?= e(__('Sort')) ?></th>
                <th><?= e(__('Parent Cat')) ?></th>
                <th><?= e(__('Sub Cat')) ?></th>
                <th><?= e(__('Icon')) ?></th>
                <th><?= e(__('Action')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $row) : ?>
            <tr>
                <td><?= e((string) ($row['sort_index'] ?? '')) ?></td>
                <td><?= e($row['parent_cat'] ?? '') ?></td>
                <td><?= e($row['name'] ?? '') ?></td>
                <td>
                    <?php if (!empty($row['image'])) : ?>
                        <i class="fa <?= e($row['image']) ?>"
                           title="<?= e($row['name'] ?? '') ?>"></i>
                    <?php else : ?>
                        -
                    <?php endif; ?>
                </td>
                <td>
                    <a href="javascript:;"
                       class="addAttr"
                       data-id="<?= (int) $row['id'] ?>"
                       data-sort_index="<?= e((string) ($row['sort_index'] ?? '')) ?>"
                       data-parent_cat="<?= e($row['parent_cat'] ?? '') ?>"
                       data-name="<?= e($row['name'] ?? '') ?>"
                       data-image="<?= e($row['image'] ?? '') ?>">
                        <i class="fa fa-edit"></i>
                    </a>
                    <a href="<?= e(url('categorie/delete/' . (int) $row['id'])) ?>">
                        <i class="fa fa-trash"></i>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<!-- === /Categories table === -->

<script>
// Pre-fill modal for edit
document.querySelectorAll('.addAttr').forEach(function (el) {
    el.addEventListener('click', function () {
        document.getElementById('id').value         = this.dataset.id         || '';
        document.getElementById('sort_index').value = this.dataset.sort_index || '';
        document.getElementById('parent_cat').value = this.dataset.parent_cat || '';
        document.getElementById('name').value       = this.dataset.name       || '';
        document.getElementById('image').value      = this.dataset.image      || '';
        document.getElementById('addModal').classList.add('open');
    });
});
</script>

<!-- === Add / edit category modal === -->
<form method="post" action="<?= e(url('categorie/submit')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="addModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="hidden" name="id" id="id" value="">

                    <div class="form-group">
                        <input type="text"
                               name="parent_cat"
                               id="parent_cat"
                               class="form-control fullwidth"
                               placeholder="<?= e(__('Parent Cat')) ?>">
                    </div>

                    <div class="form-group">
                        <input type="text"
                               name="name"
                               id="name"
                               class="form-control fullwidth"
                               placeholder="<?= e(__('Sub Cat')) ?>">
                    </div>

                    <div class="form-group">
                        <input type="text"
                               name="sort_index"
                               id="sort_index"
                               class="form-control fullwidth"
                               placeholder="<?= e(__('Sort')) ?>">
                    </div>

                    <div class="form-group">
                        <input type="text"
                               name="image"
                               id="image"
                               class="form-control fullwidth"
                               placeholder="eg fa-book">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button"
                            class="ttbtn"
                            onclick="document.getElementById('addModal').classList.remove('open');">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Add / edit category modal === -->

<?php
block_end();
theme_admin_footer();