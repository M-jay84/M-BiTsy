<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Seedbonus – list available bonus options.
 *
 * Authenticated users can exchange points.
 * Staff can add / edit / delete options via a modal.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Load user balance + bonus options
// ------------------------------------------------------------------
$user          = Auth::user();
$bonuses       = DB::run('SELECT * FROM bonus')->fetchAll(PDO::FETCH_ASSOC);
$bonusInterval = (int) floor(((int) (CONFIG['ADDBONUS'] ?? 0)) / 60);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Bonus'));
block_begin(__('Bonus'));
render_flash();
?>

<!-- === Bonus options table === -->
<div class="table-responsive">
    <div class="text-center">
        <?= sprintf(__('Seedbonus Message'), e((string) ($user->seedbonus ?? '0'))) ?>
    </div><br>

    <table class="table">
        <thead>
            <tr>
                <th><?= e(__('Option')) ?></th>
                <th><?= e(__('Type')) ?></th>
                <th><?= e(__('Points')) ?></th>
                <th><?= e(__('Exchange')) ?></th>
                <?php if (Auth::isStaff()) : ?>
                    <th><?= e(__('Staff')) ?></th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($bonuses as $row) : ?>
            <tr>
                <td><?= e($row['title'] ?? '') ?></td>
                <td><?= e($row['descr'] ?? '') ?></td>
                <td><?= e((string) ($row['cost'] ?? '')) ?></td>
                <td>
                    <form method="post" action="<?= e(url('bonus/submit')) ?>" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                    </form>
                </td>
                <?php if (Auth::isStaff()) : ?>
                    <td>
                        <a href="<?= e(url('bonus/delete/' . (int) $row['id'])) ?>">
                            <i class="fa fa-trash"></i>
                        </a>
                        <a href="javascript:;"
                           class="bonusAttr"
                           data-id="<?= (int) $row['id'] ?>"
                           data-title="<?= e($row['title'] ?? '') ?>"
                           data-cost="<?= e((string) ($row['cost'] ?? '')) ?>"
                           data-type="<?= e($row['type'] ?? '') ?>"
                           data-descr="<?= e($row['descr'] ?? '') ?>"
                           data-value="<?= e((string) ($row['value'] ?? '')) ?>"
                           title="<?= e(__('Edit')) ?>">
                            <i class="fa fa-pencil"></i>
                        </a>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table><br>

    <div class="text-center">
        <?= sprintf(
            __('Seedbonus Reward'),
            e((string) (CONFIG['BONUSPERTIME'] ?? '')),
            e((string) $bonusInterval)
        ) ?>
    </div>
</div>
<!-- === /Bonus options table === -->

<?php
block_end();

if (Auth::isStaff()) :
?>
    <!-- === Staff: add button === -->
    <p class="text-end">
        <button type="button" class="ttbtn" onclick="
            document.getElementById('id').value = '';
            document.getElementById('title').value = '';
            document.getElementById('cost').value = '';
            document.getElementById('type').value = 'invite';
            document.getElementById('descr').value = '';
            document.getElementById('value').value = '';
            document.getElementById('bonusModal').classList.add('open');
        ">
            <i class="fa fa-user-secret" title="<?= e(__('Admin')) ?>"></i>
            <?= e(__('Add')) ?>
        </button>
    </p>
    <!-- === /Staff: add button === -->

    <script>
    // Pre-fill modal for edit
    document.querySelectorAll('.bonusAttr').forEach(function (el) {
        el.addEventListener('click', function () {
            document.getElementById('id').value    = this.dataset.id    || '';
            document.getElementById('title').value = this.dataset.title || '';
            document.getElementById('cost').value  = this.dataset.cost  || '';
            document.getElementById('type').value  = this.dataset.type  || '';
            document.getElementById('descr').value = this.dataset.descr || '';
            document.getElementById('value').value = this.dataset.value || '';
            document.getElementById('bonusModal').classList.add('open');
        });
    });
    </script>

    <!-- === Add / edit bonus modal === -->
    <form method="post" action="<?= e(url('bonus/update')) ?>">
        <?= csrf_field() ?>
        <div class="modal" id="bonusModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="id" value="">

                        <div class="form-group">
                            <label for="title"><?= e(__('Title')) ?></label>
                            <input type="text" name="title" id="title" class="form-control fullwidth">
                        </div>

                        <div class="form-group">
                            <label for="cost"><?= e(__('Points')) ?></label>
                            <input type="text" name="cost" id="cost" class="form-control fullwidth">
                        </div>

                        <div class="form-group">
                            <label for="type"><?= e(__('Type')) ?></label>
                            <select name="type" id="type" class="form-control">
                                <?php foreach (['invite', 'traffic', 'VIP'] as $t) : ?>
                                    <option value="<?= e($t) ?>"><?= e($t) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="value"><?= e(__('Value')) ?></label>
                            <input type="text" name="value" id="value" class="form-control fullwidth">
                        </div>

                        <div class="form-group">
                            <label for="descr"><?= e(__('Description')) ?></label>
                            <textarea name="descr" id="descr" class="form-control" style="height:150px;"></textarea>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="ttbtn"
                                onclick="document.getElementById('bonusModal').classList.remove('open');">
                            <?= e(__('Close')) ?>
                        </button>
                        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- === /Add / edit bonus modal === -->
<?php
endif;

theme_footer();