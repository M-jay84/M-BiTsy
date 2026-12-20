<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Forum category & forum management (staff only).
 *
 * Supports:
 *  - Reorder categories:  /forumcat/admin/{catId}/{up|down}
 *  - Reorder forums:      /forumcat/admin/{catId}/{forumId}/{up|down}
 *  - Add / edit categories and forums via modals
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\ForumsHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

$id     = (int) router_param(0, 0);
$param1 = router_param(1, false);
$param2 = router_param(2, false);

// ------------------------------------------------------------------
// Optional reorder actions
// ------------------------------------------------------------------
// Forum move: /forumcat/admin/{catId}/{forumId}/{up|down}
if (($param2 === 'up' || $param2 === 'down') && $id > 0 && (int) $param1 > 0) {
    ForumsHelper::reorderForum($id, (int) $param1, $param2);
}

// Category move: /forumcat/admin/{catId}/{up|down}
if ($param1 === 'up' || $param1 === 'down') {
    ForumsHelper::reorder($id, $param1);
}

// ------------------------------------------------------------------
// Data
// ------------------------------------------------------------------
$category = ForumsHelper::getCats();

$allForums = DB::run(
    'SELECT * FROM forum_forums ORDER BY category ASC, sort ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$forumsByCat = [];

foreach ($allForums as $f) {
    $forumsByCat[(int) $f['category']][] = $f;
}

$forumData = ForumsHelper::getForums(0);
$cats      = $forumData['forumcat']   ?? $category;
$forums    = $forumData['forumforum'] ?? $allForums;
$groups    = $forumData['groups']     ?? [];

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Forums'));
block_begin(__('Forums'));
theme_admin_panel();
render_flash();
?>

<!-- === Header + add buttons === -->
<div class="rounded">
    <div class="text-center mb-3">
        <p><b><?= e(__('Forum Category')) ?></b></p><br>

        <a href="#" class="ttbtn" onclick="
            document.getElementById('cat_id').value = '';
            document.getElementById('cat_name').value = '';
            document.getElementById('cat_sort').value = '';
            document.getElementById('forumcatModal').classList.add('open');
            return false;
        "><?= e(__('Add Category')) ?></a>

        <a href="#" class="ttbtn" onclick="
            document.getElementById('forum_id').value = '';
            document.getElementById('forum_name').value = '';
            document.getElementById('forum_sort').value = '';
            document.getElementById('forum_description').value = '';
            document.getElementById('forumModal').classList.add('open');
            return false;
        "><?= e(__('Add Forum')) ?></a>
    </div>
    <!-- === /Header + add buttons === -->

    <!-- === Category + forum table === -->
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead>
                <tr>
                    <th style="width:60px"><?= e(__('ID')) ?></th>
                    <th><?= e(__('Title')) ?></th>
                    <th style="width:80px"><?= e(__('Sort')) ?></th>
                    <th style="width:100px"><?= e(__('Move')) ?></th>
                    <th style="width:90px"></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($category as $cat) :
                $cid       = (int) $cat['id'];
                $cSort     = (int) ($cat['sort'] ?? 0);
                $catForums = $forumsByCat[$cid] ?? [];
                ?>
                <!-- Category row -->
                <tr class="table-secondary">
                    <td><strong><?= $cid ?></strong></td>
                    <td>
                        <strong><?= e($cat['name'] ?? '') ?></strong>
                        <span class="text-muted small ms-2">
                            (<?= count($catForums) ?> forums)
                        </span>
                    </td>
                    <td><?= $cSort ?></td>
                    <td>
                        <?php if ($cSort === 1) : ?>
                            <a href="<?= e(url("forumcat/admin/{$cid}/down")) ?>">
                                <i class="fa fa-arrow-down"></i>
                            </a>
                        <?php else : ?>
                            <a href="<?= e(url("forumcat/admin/{$cid}/up")) ?>">
                                <i class="fa fa-arrow-up"></i>
                            </a>
                            <a href="<?= e(url("forumcat/admin/{$cid}/down")) ?>">
                                <i class="fa fa-arrow-down"></i>
                            </a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="javascript:;" class="forumcatAttr"
                           data-id="<?= $cid ?>"
                           data-name="<?= e($cat['name'] ?? '') ?>"
                           data-sort="<?= $cSort ?>">
                            <i class="fa fa-edit"></i>
                        </a>
                        <a href="<?= e(url('forumcat/catdelete/' . $cid)) ?>">
                            <i class="fa fa-trash tticon-red"></i>
                        </a>
                    </td>
                </tr>

                <!-- Forums under this category -->
                <?php if ($catForums === []) : ?>
                    <tr>
                        <td></td>
                        <td colspan="4" class="text-muted small ps-4">— no forums —</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($catForums as $row) :
                        $rid   = (int) $row['id'];
                        $fSort = (int) ($row['sort'] ?? 0);
                        ?>
                        <tr>
                            <td class="ps-4 text-muted"><?= $rid ?></td>
                            <td class="ps-4">
                                <?= e($row['name'] ?? '') ?>
                                <?php if (!empty($row['description'])) : ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= format_comment((string) $row['description']) ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?= $fSort ?></td>
                            <td>
                                <?php if ($fSort === 1) : ?>
                                    <a href="<?= e(url("forumcat/admin/{$cid}/{$rid}/down")) ?>">
                                        <i class="fa fa-arrow-down"></i>
                                    </a>
                                <?php else : ?>
                                    <a href="<?= e(url("forumcat/admin/{$cid}/{$rid}/up")) ?>">
                                        <i class="fa fa-arrow-up"></i>
                                    </a>
                                    <a href="<?= e(url("forumcat/admin/{$cid}/{$rid}/down")) ?>">
                                        <i class="fa fa-arrow-down"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="javascript:;" class="forumAttr"
                                   data-id="<?= $rid ?>"
                                   data-name="<?= e($row['name'] ?? '') ?>"
                                   data-sort="<?= $fSort ?>"
                                   data-description="<?= e($row['description'] ?? '') ?>"
                                   data-category="<?= $cid ?>"
                                   data-sub="<?= (int) ($row['sub'] ?? 0) ?>"
                                   data-minclassread="<?= (int) ($row['minclassread'] ?? 1) ?>"
                                   data-minclasswrite="<?= (int) ($row['minclasswrite'] ?? 1) ?>"
                                   data-guest_read="<?= e($row['guest_read'] ?? 'yes') ?>">
                                    <i class="fa fa-edit"></i>
                                </a>
                                <a href="<?= e(url('forumcat/forumdelete/' . $rid)) ?>">
                                    <i class="fa fa-trash tticon-red"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <!-- === /Category + forum table === -->
</div>

<!-- === Category modal === -->
<script>
document.querySelectorAll('.forumcatAttr').forEach(function (el) {
    el.addEventListener('click', function () {
        document.getElementById('cat_id').value   = this.dataset.id   || '';
        document.getElementById('cat_name').value = this.dataset.name || '';
        document.getElementById('cat_sort').value = this.dataset.sort || '';
        document.getElementById('forumcatModal').classList.add('open');
    });
});
</script>

<form method="post" action="<?= e(url('forumcat/catsubmit')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="forumcatModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="hidden" name="id" id="cat_id" value="">
                    <div class="form-group">
                        <input class="form-control fullwidth" type="text"
                               name="name" id="cat_name"
                               placeholder="<?= e(__('Name')) ?>">
                    </div>
                    <div class="form-group">
                        <input class="form-control fullwidth" type="number"
                               name="sort" id="cat_sort"
                               placeholder="<?= e(__('Sort')) ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('forumcatModal').classList.remove('open');">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Category modal === -->

<!-- === Forum modal === -->
<script>
document.querySelectorAll('.forumAttr').forEach(function (el) {
    el.addEventListener('click', function () {
        document.getElementById('forum_id').value          = this.dataset.id          || '';
        document.getElementById('forum_name').value        = this.dataset.name        || '';
        document.getElementById('forum_sort').value        = this.dataset.sort        || '';
        document.getElementById('forum_description').value = this.dataset.description || '';

        if (this.dataset.category) {
            document.querySelector('select[name="new_forum_cat"]').value = this.dataset.category;
        }
        if (this.dataset.sub) {
            document.getElementById('sub').value = this.dataset.sub;
        }
        if (this.dataset.minclassread) {
            document.getElementById('minclassread').value = this.dataset.minclassread;
        }
        if (this.dataset.minclasswrite) {
            document.getElementById('minclasswrite').value = this.dataset.minclasswrite;
        }
        if (this.dataset.guest_read) {
            var radio = document.querySelector(
                'input[name="guest_read"][value="' + this.dataset.guest_read + '"]'
            );
            if (radio) {
                radio.checked = true;
            }
        }

        document.getElementById('forumModal').classList.add('open');
    });
});
</script>

<form method="post" action="<?= e(url('forumcat/forumsubmit')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="forumModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="hidden" name="id" id="forum_id" value="">

                    <div class="form-group">
                        <label for="forum_name"><?= e(__('Name')) ?></label>
                        <input type="text" class="form-control fullwidth"
                               name="name" id="forum_name">
                    </div>

                    <div class="form-group">
                        <label for="forum_sort"><?= e(__('Sort')) ?></label>
                        <input type="text" name="sort" id="forum_sort"
                               class="form-control fullwidth">
                    </div>

                    <div class="form-group">
                        <label for="forum_description"><?= e(__('Desc')) ?></label>
                        <textarea name="description" id="forum_description"
                                  class="form-control" rows="3"></textarea>
                    </div>

                    <div class="form-group">
                        <label><?= e(__('Cat')) ?></label>
                        <select name="new_forum_cat" class="form-control">
                            <?php foreach ($cats as $row) : ?>
                                <option value="<?= (int) $row['id'] ?>">
                                    <?= e($row['name'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="sub"><?= e(__('Sub Forum Help')) ?></label>
                        <select name="sub" id="sub" class="form-control">
                            <option value="0"><?= e(__('None')) ?></option>
                            <?php foreach ($forums as $row) : ?>
                                <option value="<?= (int) $row['id'] ?>">
                                    <?= e($row['name'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="minclassread"><?= e(__('Min Class Read')) ?></label>
                        <select name="minclassread" id="minclassread" class="form-control">
                            <?php foreach ($groups as $group) : ?>
                                <option value="<?= (int) $group['group_id'] ?>">
                                    <?= e($group['level'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="minclasswrite"><?= e(__('Min Class Post')) ?></label>
                        <select name="minclasswrite" id="minclasswrite" class="form-control">
                            <?php foreach ($groups as $group) : ?>
                                <option value="<?= (int) $group['group_id'] ?>">
                                    <?= e($group['level'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><?= e(__('Forum Allow Guest Read')) ?></label><br>
                        <label>
                            <input type="radio" name="guest_read" value="yes" checked>
                            <?= e(__('Yes')) ?>
                        </label>
                        <label>
                            <input type="radio" name="guest_read" value="no">
                            <?= e(__('No')) ?>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('forumModal').classList.remove('open');">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Forum modal === -->

<?php
block_end();
theme_admin_footer();