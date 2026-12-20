<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff theme management – list, add, and delete stylesheets.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

$styles    = DB::run('SELECT * FROM stylesheets ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
$themeRoot = THEME_PATH;

theme_admin_header(__('Themes'));
block_begin(__('Themes'));
theme_admin_panel();
render_flash();
?>

<!-- === Add theme button === -->
<p class="text-center">
    <a href="#" class="ttbtn"
       onclick="document.getElementById('stylesheetModal').classList.add('open'); return false;">
        <?= e(__('Add')) ?>
    </a>
</p><br>
<!-- === /Add theme button === -->

<!-- === Theme list + bulk delete form === -->
<form method="post" action="<?= e(url('stylesheet/delete')) ?>" id="stylesheets">
    <?= csrf_field() ?>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('ID')) ?></th>
                    <th><?= e(__('Name')) ?></th>
                    <th><?= e(__('Theme Folder Name')) ?></th>
                    <th>
                        <input type="checkbox" onclick="checkAll(this.form.id)">
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($styles as $row) :
                $uri   = (string) $row['uri'];
                $dirOk = is_dir($themeRoot . '/' . $uri);
                ?>
                <tr>
                    <td><?= (int) $row['id'] ?></td>
                    <td><?= e($row['name']) ?></td>
                    <td>
                        <?= e($uri) ?>
                        <?php if (!$dirOk) : ?>
                            <b> — <?= e(__('Theme Dir Dont Exist')) ?></b>
                        <?php endif; ?>
                    </td>
                    <td>
                        <input type="checkbox" name="ids[]" value="<?= (int) $row['id'] ?>">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Delete')) ?></button>
    </p>
</form>
<!-- === /Theme list + bulk delete form === -->

<!-- === Add theme modal === -->
<form method="post" action="<?= e(url('stylesheet/add')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="stylesheetModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="name"><?= e(__('Theme Name Of New')) ?></label>
                        <input type="text" name="name" id="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="uri"><?= e(__('Theme Folder Name Case Sensitive')) ?></label>
                        <input type="text" name="uri" id="uri" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('stylesheetModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Add theme modal === -->

<?php
block_end();
theme_admin_footer();