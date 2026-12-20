<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Site rules page.
 *
 * Public rules are visible to everyone (subject to MEMBERSONLY).
 * Non-public rules require the viewer’s class to meet the rule’s min class.
 * Staff can add, edit, and delete rules via a modal.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Access check
// ------------------------------------------------------------------
if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$rules   = DB::run('SELECT * FROM rules ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$isStaff = Auth::isStaff();

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Rule'));
render_flash();

foreach ($rules as $row) {
    $public = ($row['public'] ?? '') === 'yes';
    $canSee = $public
        || (!$public && (int) ($row['class'] ?? 0) <= (int) ($currentUser->class ?? 0));

    if (!$canSee) {
        continue;
    }

    // === Rule block ===
    block_begin(e($row['title'] ?? ''));
    echo format_comment($row['text'] ?? '');

    if ($isStaff) {
        echo '<div class="text-end" style="margin-top:12px">';
        echo '<a href="javascript:;" class="rules-edit" '
           . 'data-id="' . (int) $row['id'] . '" '
           . 'data-title="' . e($row['title'] ?? '') . '" '
           . 'data-public="' . e($row['public'] ?? 'yes') . '" '
           . 'data-class="' . e((string) ($row['class'] ?? '')) . '" '
           . 'data-text="' . e($row['text'] ?? '') . '">'
           . '<i class="fa fa-pencil"></i> ' . e(__('Edit')) . '</a> &nbsp; ';

        echo '<a href="' . e(url('rule/delete/' . (int) $row['id'])) . '" '
           . 'onclick="return confirm(\'' . e(__('Are You Sure')) . '\')">'
           . '<i class="fa fa-trash"></i> ' . e(__('Delete')) . '</a>';
        echo '</div>';
    }

    block_end();
    // === /Rule block ===
}

if ($isStaff) :
?>
    <!-- === Add rule button === -->
    <div class="text-end" style="margin:15px 0">
        <button type="button" class="ttbtn" id="addRuleBtn">
            <i class="fa fa-plus"></i> <?= e(__('Add')) ?>
        </button>
    </div>
    <!-- === /Add rule button === -->

    <!-- === Add / Edit rule modal === -->
    <form method="post" action="<?= e(url('rule/edit')) ?>">
        <?= csrf_field() ?>
        <div class="modal" id="rulesModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="rule_id" value="0">

                        <label for="rule_title"><?= e(__('Title')) ?></label>
                        <input type="text" name="title" id="rule_title" class="fullwidth" required>

                        <label for="rule_text"><?= e(__('Rule')) ?></label>
                        <textarea name="text" id="rule_text" rows="10" class="fullwidth" required></textarea>

                        <label for="rule_public"><?= e(__('Public')) ?></label>
                        <select name="public" id="rule_public">
                            <option value="yes"><?= e(__('Yes')) ?></option>
                            <option value="no"><?= e(__('No')) ?></option>
                        </select>

                        <label for="rule_class"><?= e(__('Min Class')) ?></label>
                        <input type="number" name="classs" id="rule_class" min="0" value="0">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="ttbtn"
                                onclick="document.getElementById('rulesModal').classList.remove('open')">
                            <?= e(__('Close')) ?>
                        </button>
                        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- === /Add / Edit rule modal === -->

    <script>
    // Open modal empty for a new rule
    document.getElementById('addRuleBtn')?.addEventListener('click', function () {
        document.getElementById('rule_id').value = '0';
        document.getElementById('rule_title').value = '';
        document.getElementById('rule_text').value = '';
        document.getElementById('rule_public').value = 'yes';
        document.getElementById('rule_class').value = '0';
        document.getElementById('rulesModal').classList.add('open');
    });

    // Open modal pre-filled for editing
    document.querySelectorAll('.rules-edit').forEach(function (el) {
        el.addEventListener('click', function () {
            document.getElementById('rule_id').value = this.dataset.id || '0';
            document.getElementById('rule_title').value = this.dataset.title || '';
            document.getElementById('rule_text').value = this.dataset.text || '';
            document.getElementById('rule_public').value = this.dataset.public || 'yes';
            document.getElementById('rule_class').value = this.dataset.class || '0';
            document.getElementById('rulesModal').classList.add('open');
        });
    });
    </script>
<?php
endif;
theme_footer();