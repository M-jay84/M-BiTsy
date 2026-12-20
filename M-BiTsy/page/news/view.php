<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * News management (staff only).
 *
 * Lists all news items with add/edit modal.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Load all news items
// ------------------------------------------------------------------
$news = DB::run(
    'SELECT * FROM news ORDER BY added DESC'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('News'));
block_begin(__('News'));
theme_admin_panel();
render_flash();
?>

<!-- === Add button === -->
<p class="text-center">
    <a href="#" class="ttbtn" onclick="
        document.getElementById('id').value = '';
        document.getElementById('title').value = '';
        document.getElementById('newsModal').classList.add('open');
        return false;
    "><?= e(__('Add')) ?></a>
</p><br>
<!-- === /Add button === -->

<!-- === News list === -->
<?php if ($news === []) : ?>
    <p class="text-center"><?= e(__('No News')) ?></p>
<?php else : ?>
    <?php foreach ($news as $row) :
        $body  = format_comment($row['body'] ?? '');
        $added = e(date('j F y', strtotime(user_timezone_date($row['added'] ?? ''))))
               . ' (' . e(get_elapsed_time(strtotime((string) ($row['added'] ?? 'now')))) . ' ago)';
        ?>
        <div class="border-box rounded p-3 mb-3">
            <?= $added ?> — by <?= coloredname((int) ($row['userid'] ?? 0)) ?>
            <a href="<?= e(url('news/delete/' . (int) ($row['id'] ?? 0))) ?>">
                <i class="fa fa-trash"></i>
            </a>
            <a href="javascript:;" class="newsAttr"
               data-id="<?= (int) ($row['id'] ?? 0) ?>"
               data-body="<?= e($row['body'] ?? '') ?>"
               data-title="<?= e($row['title'] ?? '') ?>">
                <i class="fa fa-edit"></i>
            </a><br>
            <b><?= e($row['title'] ?? '') ?></b><br>
            <?= $body ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<!-- === /News list === -->

<script>
// Wire up edit icons to open the modal pre-filled
document.querySelectorAll('.newsAttr').forEach(function (el) {
    el.addEventListener('click', function () {
        document.getElementById('id').value = this.dataset.id || '';
        document.getElementById('title').value = this.dataset.title || '';
        var bodyEl = document.getElementById('body');
        if (bodyEl) {
            bodyEl.value = this.dataset.body || '';
        }
        document.getElementById('newsModal').classList.add('open');
    });
});
</script>

<!-- === Add / Edit news modal === -->
<form id="submit" method="post" action="<?= e(url('news/submit')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="newsModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="hidden" name="id" id="id" value="">
                    <div class="form-group">
                        <label for="title"><?= e(__('Title')) ?></label>
                        <input type="text" name="title" id="title" class="form-control fullwidth">
                    </div>
                    <?php textbbcode('submit', 'body'); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('newsModal').classList.remove('open');">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Add / Edit news modal === -->

<?php
block_end();
theme_admin_footer();