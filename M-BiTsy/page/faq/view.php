<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * FAQ page.
 *
 * Public users only see sections/items with flag = 1 (normal).
 * Staff can add, edit, and delete sections and items via modals.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$isStaff = Auth::isStaff();

// ------------------------------------------------------------------
// Load sections and items
// ------------------------------------------------------------------
$sections = DB::run(
    "SELECT id, question, answer, flag, type, `order`
     FROM faq
     WHERE type = 'categ'
     ORDER BY `order` ASC, id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$items = DB::run(
    "SELECT id, question, answer, flag, type, categ, `order`
     FROM faq
     WHERE type = 'item'
     ORDER BY `order` ASC, id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Group items by section
$bySection = [];

foreach ($items as $item) {
    $cid = (int) ($item['categ'] ?? 0);
    $bySection[$cid][] = $item;
}

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('FAQ'));
block_begin(__('FAQ'));
render_flash();

if ($isStaff) :
?>
    <!-- === Staff: add section button === -->
    <p class="text-end">
        <a href="#" class="ttbtn" onclick="openSectionModal(); return false;">
            <?= e(__('Add Section')) ?>
        </a>
    </p>
    <!-- === /Staff: add section button === -->
<?php endif; ?>

<!-- === FAQ list === -->
<div class="faq-list">
<?php foreach ($sections as $sec) :
    $sid  = (int) $sec['id'];
    $flag = (int) ($sec['flag'] ?? 0);

    // Guests/members only see normal sections
    if (!$isStaff && $flag !== 1) {
        continue;
    }

    $status = match ($flag) {
        0       => __('Hidden'),
        1       => __('Normal'),
        default => (string) $flag,
    };
    ?>
    <!-- === Section: <?= e(stripslashes((string) $sec['question'])) ?> === -->
    <div class="faq-section">
        <h3 class="faq-section-title">
            <?= e(stripslashes((string) $sec['question'])) ?>

            <?php if ($isStaff) : ?>
                <small class="text-muted">(<?= e($status) ?>)</small>

                <a href="<?= e(url('faq/delete/' . $sid)) ?>" title="<?= e(__('Delete')) ?>">
                    <i class="fa fa-trash tticon-red"></i>
                </a>

                <a href="#" title="<?= e(__('Edit')) ?>"
                   onclick="openSectionModal(
                       <?= $sid ?>,
                       <?= htmlspecialchars(json_encode((string) $sec['question']), ENT_QUOTES, 'UTF-8') ?>,
                       <?= $flag ?>
                   ); return false;">
                    <i class="fa fa-edit"></i>
                </a>

                <a href="#" title="<?= e(__('Add')) ?>"
                   onclick="openItemModal(0, <?= $sid ?>, '', '', 1); return false;">
                    <i class="fa fa-plus"></i>
                </a>
            <?php endif; ?>
        </h3>

        <?php foreach ($bySection[$sid] ?? [] as $item) :
            $iid   = (int) $item['id'];
            $iflag = (int) ($item['flag'] ?? 0);

            if (!$isStaff && $iflag === 0) {
                continue;
            }
            ?>
            <details class="faq-item">
                <summary>
                    <span class="faq-question">
                        <?= e(stripslashes((string) $item['question'])) ?>
                    </span>

                    <?php if ($isStaff) : ?>
                        <span class="faq-item-actions">
                            <a href="<?= e(url('faq/delete/' . $iid)) ?>"
                               title="<?= e(__('Delete')) ?>"
                               onclick="event.stopPropagation();">
                                <i class="fa fa-trash tticon-red"></i>
                            </a>

                            <a href="#"
                               title="<?= e(__('Edit')) ?>"
                               onclick="event.preventDefault(); event.stopPropagation(); openItemModal(
                                   <?= $iid ?>,
                                   <?= $sid ?>,
                                   <?= htmlspecialchars(json_encode((string) $item['question']), ENT_QUOTES, 'UTF-8') ?>,
                                   <?= htmlspecialchars(json_encode((string) $item['answer']), ENT_QUOTES, 'UTF-8') ?>,
                                   <?= $iflag ?>
                               );">
                                <i class="fa fa-edit"></i>
                            </a>
                        </span>
                    <?php endif; ?>
                </summary>

                <div class="faq-answer">
                    <?= format_comment((string) ($item['answer'] ?? '')) ?>
                </div>
            </details>
        <?php endforeach; ?>
    </div>
    <!-- === /Section === -->
<?php endforeach; ?>
</div>
<!-- === /FAQ list === -->

<?php if ($isStaff) : ?>

<!-- === Section modal === -->
<form method="post" action="<?= e(url('faq/section')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="sectionModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="hidden" name="id" id="s_id" value="0">

                    <div class="form-group">
                        <label for="s_title"><?= e(__('Title')) ?></label>
                        <input type="text" name="title" id="s_title" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="s_flag"><?= e(__('Status')) ?></label>
                        <select name="flag" id="s_flag" class="form-control">
                            <option value="1"><?= e(__('Normal')) ?></option>
                            <option value="0"><?= e(__('Hidden')) ?></option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('sectionModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Save')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Section modal === -->

<!-- === Item modal === -->
<form method="post" action="<?= e(url('faq/item')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="itemModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="hidden" name="id" id="i_id" value="0">
                    <input type="hidden" name="categ" id="i_categ" value="0">

                    <div class="form-group">
                        <label for="i_title"><?= e(__('Title')) ?></label>
                        <input type="text" name="title" id="i_title" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="i_answer"><?= e(__('Answer')) ?></label>
                        <textarea name="answer" id="i_answer" class="form-control" rows="10" required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="i_flag"><?= e(__('Status')) ?></label>
                        <select name="flag" id="i_flag" class="form-control">
                            <option value="1"><?= e(__('Normal')) ?></option>
                            <option value="0"><?= e(__('Hidden')) ?></option>
                            <option value="2"><?= e(__('Updated')) ?></option>
                            <option value="3"><?= e(__('New')) ?></option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('itemModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Save')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Item modal === -->

<script>
// Open section modal empty (add) or pre-filled (edit)
function openSectionModal(id, title, flag) {
    document.getElementById('s_id').value    = id || 0;
    document.getElementById('s_title').value = title || '';
    document.getElementById('s_flag').value  = (flag === 0 || flag) ? String(flag) : '1';
    document.getElementById('sectionModal').classList.add('open');
}

// Open item modal empty (add) or pre-filled (edit)
function openItemModal(id, categ, title, answer, flag) {
    document.getElementById('i_id').value     = id || 0;
    document.getElementById('i_categ').value  = categ || 0;
    document.getElementById('i_title').value  = title || '';
    document.getElementById('i_answer').value = answer || '';
    document.getElementById('i_flag').value   = (flag === 0 || flag) ? String(flag) : '1';
    document.getElementById('itemModal').classList.add('open');
}
</script>

<?php
endif;

block_end();
theme_footer();