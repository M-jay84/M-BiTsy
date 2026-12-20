<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff tag management – list, add, edit, and delete tags.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

$tags = DB::run(
    'SELECT * FROM tags ORDER BY name ASC'
)->fetchAll(PDO::FETCH_ASSOC);

theme_admin_header(__('Tags'));
block_begin(__('Tags'));
theme_admin_panel();
render_flash();
?>

<!-- === Add tag button === -->
<p class="text-center mb-3">
    <a href="#" class="ttbtn" onclick="openTagModal(); return false;">
        <?= e(__('Add')) ?>
    </a>
</p>
<!-- === /Add tag button === -->

<!-- === Tag list + bulk delete form === -->
<form method="post" action="<?= e(url('tag/delete')) ?>">
    <?= csrf_field() ?>

    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    <th style="width:40px">
                        <input type="checkbox" onclick="
                            document.querySelectorAll('input[name=\'ids[]\']')
                                .forEach(function (cb) { cb.checked = this.checked; }.bind(this));
                        ">
                    </th>
                    <th><?= e(__('Name')) ?></th>
                    <th><?= e(__('Colour')) ?></th>
                    <th><?= e(__('Type')) ?></th>
                    <th style="width:90px"></th>
                </tr>
            </thead>
            <tbody>
            <?php if ($tags === []) : ?>
                <tr>
                    <td colspan="5" class="text-center text-muted py-4"><?= __('No tags yet')  ?></td>
                </tr>
            <?php else : ?>
                <?php foreach ($tags as $row) :
                    $id = (int) $row['id'];
                    ?>
                    <tr>
                        <td>
                            <input type="checkbox" name="ids[]" value="<?= $id ?>">
                        </td>
                        <td>
                            <span class="tag-badge active" style="--tag-color: <?= e($row['colour']) ?>">
                               <a href="<?= url('tag/index/'.$row['name']) ?>"><?= e($row['name']) ?></a>
                            </span>
                        </td>
                        <td><code><?= e($row['colour']) ?></code></td>
                        <td><?= e($row['type'] ?? 'torrent') ?></td>
                        <td>
                            <a href="javascript:;" class="tagEdit"
                               data-id="<?= $id ?>"
                               data-name="<?= e($row['name']) ?>"
                               data-colour="<?= e($row['colour']) ?>"
                               data-type="<?= e($row['type'] ?? 'torrent') ?>">
                                <i class="fa fa-edit"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="text-center mt-3">
        <button type="submit" class="ttbtn ttbtn-danger">
            <?= e(__('Delete Selected')) ?>
        </button>
    </div>
</form>
<!-- === /Tag list + bulk delete form === -->

<!-- === Add / Edit modal === -->
<form method="post" action="<?= e(url('tag/submit')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="tagModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="hidden" name="id" id="tag_id" value="">

                    <div class="form-group">
                        <label for="tag_name"><?= e(__('Name')) ?></label>
                        <input type="text" name="name" id="tag_name"
                               class="form-control" required minlength="2" maxlength="25">
                    </div>

                    <div class="form-group">
                        <label for="tag_colour"><?= e(__('Colour')) ?></label>
                        <input type="color" name="colour" id="tag_colour"
                               class="form-control" value="#666666"
                               style="height:42px; padding:4px;">
                    </div>

                    <div class="form-group">
                        <label for="tag_type"><?= e(__('Type')) ?></label>
                        <select name="type" id="tag_type" class="form-control">
                            <option value="torrent">torrent</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('tagModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Save')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Add / Edit modal === -->

<script>
// Open the modal (empty = add, with data = edit)
function openTagModal(data) {
    data = data || null;

    document.getElementById('tag_id').value = '';
    document.getElementById('tag_name').value = '';
    document.getElementById('tag_colour').value = '#666666';
    document.getElementById('tag_type').value = 'torrent';

    if (data) {
        document.getElementById('tag_id').value = data.id || '';
        document.getElementById('tag_name').value = data.name || '';
        document.getElementById('tag_colour').value = data.colour || '#666666';
        document.getElementById('tag_type').value = data.type || 'torrent';
    }

    document.getElementById('tagModal').classList.add('open');
}

// Wire up edit icons
document.querySelectorAll('.tagEdit').forEach(function (el) {
    el.addEventListener('click', function () {
        openTagModal({
            id: this.dataset.id,
            name: this.dataset.name,
            colour: this.dataset.colour,
            type: this.dataset.type
        });
    });
});
</script>

<?php
block_end();
theme_admin_footer();