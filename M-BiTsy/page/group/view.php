<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Group & permission-set management (staff only).
 *
 * Lists all groups and permission sets, with add/edit modals.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Load groups with their assigned permission name
// ------------------------------------------------------------------
$groups = DB::run(
    'SELECT g.*, p.permission_name
     FROM groups g
     LEFT JOIN permissions p ON p.permission_id = g.permission_id
     ORDER BY g.staff_sort ASC, g.group_id ASC'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// All permission sets (for dropdown + management)
// ------------------------------------------------------------------
$permissions = DB::run(
    'SELECT * FROM permissions ORDER BY permission_id ASC'
)->fetchAll(PDO::FETCH_ASSOC);

// Labels for the permission fields shown in the modal
$permFields = [
    'view_torrents'   => __('View Torrents'),
    'edit_torrents'   => __('Edit Torrents'),
    'delete_torrents' => __('Delete Torrents'),
    'view_users'      => __('View Users'),
    'edit_users'      => __('Edit Users'),
    'delete_users'    => __('Delete Users'),
    'view_news'       => __('View News'),
    'edit_news'       => __('Edit News'),
    'delete_news'     => __('Delete News'),
    'view_forum'      => __('View Forum'),
    'edit_forum'      => __('Edit Forum'),
    'delete_forum'    => __('Delete Forum'),
    'can_upload'      => __('Can Upload'),
    'can_download'    => __('Can Download'),
    'control_panel'   => __('Control Panel'),
];

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Groups'));
block_begin(__('Groups'));
theme_admin_panel();
render_flash();
?>

<!-- === Groups section === -->
<div>
    <h4 class="text-center mb-0"><?= e(__('Groups')) ?></h4>
    <div>
        <a href="#" class="ttbtn" onclick="openGroupModal(); return false;">
            <?= e(__('Add Group')) ?>
        </a>
    </div>
</div>

<div class="table-responsive mb-5">
    <table class="table table-sm align-middle">
        <thead>
            <tr>
                <th>ID</th>
                <th><?= e(__('Name')) ?></th>
                <th><?= e(__('Permission Set')) ?></th>
                <th><?= e(__('Staff')) ?></th>
                <th><?= e(__('Sort')) ?></th>
                <th><?= e(__('Slots')) ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($groups as $row) :
            $gid   = (int) $row['group_id'];
            $color = ltrim((string) ($row['Color'] ?? 'fff'), '#');
            ?>
            <tr>
                <td><?= $gid ?></td>
                <td>
                    <span style="color:#<?= e($color) ?>; font-weight:600">
                        <?= e($row['level'] ?? '') ?>
                    </span>
                </td>
                <td><?= e($row['permission_name'] ?? '—') ?></td>
                <td>
                    <?= ($row['staff_page'] ?? '') === 'yes' ? e(__('Yes')) : e(__('No')) ?>
                    <?= ($row['staff_public'] ?? '') === 'yes' ? ' ' . e(__('public')) : '' ?>
                </td>
                <td><?= (int) ($row['staff_sort'] ?? 0) ?></td>
                <td><?= (int) ($row['maxslots'] ?? 0) ?></td>
                <td class="text-nowrap">
                    <a href="javascript:;" class="groupEdit"
                       data-group='<?= e(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                        <i class="fa fa-edit"></i>
                    </a>
                    <a href="<?= e(url('group/delete/' . $gid)) ?>" class="ms-2">
                        <i class="fa fa-trash tticon-red"></i>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<!-- === /Groups section === -->

<!-- === Permission sets section === -->
<div">
    <h4 class="text-center mb-0"><?= e(__('Permission Sets')) ?></h4>
    <a href="#" class="ttbtn" onclick="openPermModal(); return false;">
        <?= e(__('Add Permission Set')) ?>
    </a>
</div>

<div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead>
            <tr>
                <th><?= e(__('ID')) ?></th>
                <th><?= e(__('Name')) ?></th>
                <th><?= e(__('Torrents')) ?></th>
                <th><?= e(__('Users')) ?></th>
                <th><?= e(__('News')) ?></th>
                <th><?= e(__('Forum')) ?></th>
                <th><?= e(__('Upload')) ?></th>
                <th><?= e(__('Download')) ?></th>
                <th><?= e(__('CP')) ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($permissions as $row) :
            $pid = (int) $row['permission_id'];
            ?>
            <tr>
                <td><?= $pid ?></td>
                <td><strong><?= e($row['permission_name'] ?? '') ?></strong></td>
                <td>
                    <?= ($row['view_torrents'] ?? 'yes')[0] ?>/
                    <?= ($row['edit_torrents'] ?? 'no')[0] ?>/
                    <?= ($row['delete_torrents'] ?? 'no')[0] ?>
                </td>
                <td>
                    <?= ($row['view_users'] ?? 'yes')[0] ?>/
                    <?= ($row['edit_users'] ?? 'no')[0] ?>/
                    <?= ($row['delete_users'] ?? 'no')[0] ?>
                </td>
                <td>
                    <?= ($row['view_news'] ?? 'yes')[0] ?>/
                    <?= ($row['edit_news'] ?? 'no')[0] ?>/
                    <?= ($row['delete_news'] ?? 'no')[0] ?>
                </td>
                <td>
                    <?= ($row['view_forum'] ?? 'yes')[0] ?>/
                    <?= ($row['edit_forum'] ?? 'no')[0] ?>/
                    <?= ($row['delete_forum'] ?? 'no')[0] ?>
                </td>
                <td><?= ($row['can_upload'] ?? 'yes')[0] ?></td>
                <td><?= ($row['can_download'] ?? 'yes')[0] ?></td>
                <td><?= ($row['control_panel'] ?? 'no')[0] ?></td>
                <td class="text-nowrap">
                    <a href="javascript:;" class="permEdit"
                       data-perm='<?= e(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                        <i class="fa fa-edit"></i>
                    </a>
                    <?php if ($pid !== 1) : // Never show delete on Standard ?>
                        <a href="<?= e(url('permissions/delete/' . $pid)) ?>" class="ms-2">
                            <i class="fa fa-trash tticon-red"></i>
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<!-- === /Permission sets section === -->

<!-- === Group modal === -->
<form method="post" action="<?= e(url('group/submit')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="groupModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="hidden" name="group_id" id="group_id" value="">

                    <div class="form-group">
                        <label for="level"><?= e(__('Name')) ?></label>
                        <input type="text" name="level" id="level" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="Color"><?= e(__('Colour')) ?></label>
                        <input type="text" name="Color" id="Color" class="form-control" placeholder="#FF0000">
                    </div>

                    <div class="form-group">
                        <label for="permission_id"><?= e(__('Permission Set')) ?></label>
                        <select name="permission_id" id="permission_id" class="form-control" required>
                            <option value="">— Select —</option>
                            <?php foreach ($permissions as $p) : ?>
                                <option value="<?= (int) $p['permission_id'] ?>">
                                    <?= e($p['permission_name'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="maxslots"><?= e(__('Max Slots')) ?></label>
                                <input type="number" name="maxslots" id="maxslots" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="staff_sort"><?= e(__('Staff Sort')) ?></label>
                                <input type="number" name="staff_sort" id="staff_sort" class="form-control" value="0">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="staff_page"><?= e(__('Staff Page')) ?></label>
                                <select name="staff_page" id="staff_page" class="form-control">
                                    <option value="no"><?= e(__('No')) ?></option>
                                    <option value="yes"><?= e(__('Yes')) ?></option>
                                </select>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="staff_public"><?= e(__('Staff Public')) ?></label>
                                <select name="staff_public" id="staff_public" class="form-control">
                                    <option value="no"><?= e(__('No')) ?></option>
                                    <option value="yes"><?= e(__('Yes')) ?></option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('groupModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Save')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Group modal === -->

<!-- === Permission set modal === -->
<form method="post" action="<?= e(url('permissions/submit')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="permModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-body" style="max-height: 80vh; overflow-y: auto;">
                    <input type="hidden" name="permission_id" id="perm_id" value="">

                    <div class="form-group">
                        <label for="permission_name"><?= e(__('Permission Name')) ?></label>
                        <input type="text" name="permission_name" id="permission_name"
                               class="form-control" required>
                    </div>

                    <div class="row g-2">
                        <?php foreach ($permFields as $field => $label) : ?>
                            <div class="col-6 col-md-4">
                                <label class="small" for="perm_<?= e($field) ?>"><?= e($label) ?></label>
                                <select name="<?= e($field) ?>" id="perm_<?= e($field) ?>"
                                        class="form-control form-control-sm">
                                    <option value="yes"><?= e(__('Yes')) ?></option>
                                    <option value="no"><?= e(__('No')) ?></option>
                                </select>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('permModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Save')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Permission set modal === -->

<script>
// Open group modal empty (add) or pre-filled (edit)
function openGroupModal(data) {
    data = data || null;

    document.getElementById('group_id').value = '';
    document.getElementById('level').value = '';
    document.getElementById('Color').value = '';
    document.getElementById('permission_id').value = '';
    document.getElementById('maxslots').value = '0';
    document.getElementById('staff_sort').value = '0';
    document.getElementById('staff_page').value = 'no';
    document.getElementById('staff_public').value = 'no';

    if (data) {
        document.getElementById('group_id').value = data.group_id || '';
        document.getElementById('level').value = data.level || '';
        document.getElementById('Color').value = data.Color || '';
        document.getElementById('permission_id').value = data.permission_id || '';
        document.getElementById('maxslots').value = data.maxslots || 0;
        document.getElementById('staff_sort').value = data.staff_sort || 0;
        document.getElementById('staff_page').value = data.staff_page || 'no';
        document.getElementById('staff_public').value = data.staff_public || 'no';
    }

    document.getElementById('groupModal').classList.add('open');
}

// Open permission modal empty (add) or pre-filled (edit)
function openPermModal(data) {
    data = data || null;

    document.getElementById('perm_id').value = '';
    document.getElementById('permission_name').value = '';

    document.querySelectorAll('#permModal select').forEach(function (el) {
        el.value = 'no';
    });

    if (data) {
        document.getElementById('perm_id').value = data.permission_id || '';
        document.getElementById('permission_name').value = data.permission_name || '';

        <?php foreach (array_keys($permFields) as $field) : ?>
        if (data.<?= $field ?> !== undefined) {
            document.getElementById('perm_<?= $field ?>').value = data.<?= $field ?>;
        }
        <?php endforeach; ?>
    }

    document.getElementById('permModal').classList.add('open');
}

// Wire up edit icons
document.querySelectorAll('.groupEdit').forEach(function (el) {
    el.addEventListener('click', function () {
        openGroupModal(JSON.parse(el.dataset.group));
    });
});

document.querySelectorAll('.permEdit').forEach(function (el) {
    el.addEventListener('click', function () {
        openPermModal(JSON.parse(el.dataset.perm));
    });
});
</script>

<?php
block_end();
theme_admin_footer();