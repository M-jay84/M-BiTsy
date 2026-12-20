<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Forum topic list for a single forum.
 *
 * Route: /topic/view/{forumid}
 *
 * Shows topics with read status, last post, and moderator actions.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (($currentUser->view_forum ?? '') !== 'yes' && !Auth::isStaff()) {
    redirect('home', __('Forum Banned'), 'info');
}

$forumId = (int) router_param(0, 0);

if ($forumId < 1) {
    redirect('forum/view', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Load forum + category
// ------------------------------------------------------------------
$forum = DB::run(
    'SELECT f.*, c.name AS cat_name
     FROM forum_forums f
     LEFT JOIN forumcats c ON c.id = f.category
     WHERE f.id = ?',
    [$forumId]
)->fetch(PDO::FETCH_ASSOC);

if (
    !$forum
    || (
        (int) ($currentUser->class ?? 0) < (int) ($forum['minclassread'] ?? 0)
        && ($forum['guest_read'] ?? '') === 'no'
    )
) {
    redirect('forum/view', __('Forums Not Permit'), 'info');
}

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    'SELECT COUNT(*) FROM forum_topics WHERE forumid = ?',
    [$forumId]
)->fetchColumn();

[$pager, $limit] = pagination(25, $count, url('topic/view/' . $forumId) . '?');

// ------------------------------------------------------------------
// Topic list (with last-post info)
// ------------------------------------------------------------------
$topics = DB::run(
    "SELECT t.*,
            (SELECT COUNT(*) FROM forum_posts p WHERE p.topicid = t.id) AS replies,
            lp.userid AS last_userid,
            lp.added AS last_added
     FROM forum_topics t
     LEFT JOIN forum_posts lp ON lp.id = t.lastpost
     WHERE t.forumid = ?
     ORDER BY t.sticky DESC, t.lastpost DESC
     $limit",
    [$forumId]
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// Read status for the current user
// ------------------------------------------------------------------
$readMap = [];

if (!empty($currentUser->id) && $topics !== []) {
    $topicIds = array_column($topics, 'id');
    $placeholders = implode(',', array_fill(0, count($topicIds), '?'));

    $reads = DB::run(
        "SELECT topicid, lastpostread
         FROM forum_readposts
         WHERE userid = ? AND topicid IN ($placeholders)",
        array_merge([(int) $currentUser->id], $topicIds)
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($reads as $r) {
        $readMap[(int) $r['topicid']] = (int) $r['lastpostread'];
    }
}

$canMod = ($currentUser->edit_forum ?? '') === 'yes'
       || ($currentUser->delete_forum ?? '') === 'yes'
       || ($currentUser->delete_news ?? '') === 'yes';

// ------------------------------------------------------------------
// Breadcrumb
// ------------------------------------------------------------------
$breadcrumb = '<a href="' . e(url('forum/view')) . '">' . e(__('Forum')) . '</a>';

if (!empty($forum['cat_name'])) {
    $breadcrumb .= ' / ' . e($forum['cat_name']);
}

$breadcrumb .= ' / <a href="' . e(url('topic/view/' . $forumId)) . '">'
             . e($forum['name'] ?? '') . '</a>';

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Forum'));
block_begin(__('Forum'));
render_flash();
ForumsHelper::forumheader($breadcrumb);
?>

<!-- === New topic button === -->
<div class="text-end mb-3">
    <?php if ((int) ($currentUser->class ?? 0) >= (int) ($forum['minclasswrite'] ?? 0)) : ?>
        <a href="#" class="ttbtn"
           onclick="document.getElementById('postModal').classList.add('open'); return false;">
            <?= e(__('New Topic')) ?>
        </a>
    <?php endif; ?>
</div>
<!-- === /New topic button === -->

<!-- === Topic list table === -->
<div class="table-responsive rounded">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <th style="width:50px"><?= e(__('Read')) ?></th>
                <th><?= e(__('Topic')) ?></th>
                <th style="width:80px"><?= e(__('Replies')) ?></th>
                <th style="width:80px"><?= e(__('Views')) ?></th>
                <th style="width:140px"><?= e(__('Author')) ?></th>
                <th style="width:180px"><?= e(__('Last Post')) ?></th>
                <?php if ($canMod) : ?>
                    <th style="width:110px"><?= e(__('Moderate')) ?></th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php if ($topics === []) : ?>
            <tr>
                <td colspan="<?= $canMod ? 7 : 6 ?>" class="text-center text-muted py-4">
                    <?= e(__('No Topics')) ?>
                </td>
            </tr>
        <?php else : ?>
            <?php foreach ($topics as $row) :
                $tid      = (int) $row['id'];
                $lastRead = $readMap[$tid] ?? 0;
                $isNew    = !$lastRead || (int) $row['lastpost'] > $lastRead;

                // Icon priority: locked > sticky > new/read
                $icon = $isNew
                    ? '<i class="fa fa-file-text tticon-red" title="(' . __('New') . ')"></i>'
                    : '<i class="fa fa-file-text" title="(' . __('Read') . ')"></i>';

                if (($row['locked'] ?? '') === 'yes') {
                    $icon = '<i class="fa fa-lock" title="(' . __('Locked') . ')"></i>';
                }

                if (($row['sticky'] ?? '') === 'yes') {
                    $icon = '<i class="fa fa-exclamation" title="(' . __('Sticky') . ')"></i> ' . $icon;
                }
                ?>
                <tr>
                    <td><?= $icon ?></td>
                    <td>
                        <a href="<?= e(url('post/view/' . $tid)) ?>">
                            <b><?= e(stripslashes($row['subject'] ?? '')) ?></b>
                        </a>
                    </td>
                    <td><?= max(0, (int) $row['replies'] - 1) ?></td>
                    <td><?= (int) ($row['views'] ?? 0) ?></td>
                    <td><?= coloredname((int) $row['userid']) ?></td>
                    <td class="small">
                        <?php if (!empty($row['last_userid'])) : ?>
                            <?= coloredname((int) $row['last_userid']) ?><br>
                            <span class="text-muted">
                                <?= e(date('j F y', strtotime(user_timezone_date($row['last_added'] ?? '')))) ?>
                            </span>
                        <?php else : ?>
                            —
                        <?php endif; ?>
                    </td>
                    <?php if ($canMod) : ?>
                        <td class="text-nowrap">
                            <?php if (($row['locked'] ?? '') === 'yes') : ?>
                                <a href="<?= e(url("topic/action/{$forumId}/{$tid}/unlock")) ?>" title="Unlock">
                                    <i class="fa fa-unlock" style="color:#f87171"></i>
                                </a>
                            <?php else : ?>
                                <a href="<?= e(url("topic/action/{$forumId}/{$tid}/lock")) ?>" title="Lock">
                                    <i class="fa fa-lock"></i>
                                </a>
                            <?php endif; ?>

                            <?php if (($row['sticky'] ?? '') === 'yes') : ?>
                                <a href="<?= e(url("topic/action/{$forumId}/{$tid}/unsticky")) ?>" title="Unsticky">
                                    <i class="fa fa-exclamation" style="color:#f87171"></i>
                                </a>
                            <?php else : ?>
                                <a href="<?= e(url("topic/action/{$forumId}/{$tid}/sticky")) ?>" title="Sticky">
                                    <i class="fa fa-exclamation"></i>
                                </a>
                            <?php endif; ?>

                            <a href="<?= e(url('topic/delete/' . $tid)) ?>" title="Delete">
                                <i class="fa fa-trash tticon-red"></i>
                            </a>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<!-- === /Topic list table === -->

<?= $pager ?>

<?php if ((int) ($currentUser->class ?? 0) >= (int) ($forum['minclasswrite'] ?? 0)) : ?>
    <!-- === New topic modal === -->
    <form name="form" action="<?= e(url('topic/submit/' . $forumId)) ?>"
          method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal" id="postModal">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-body">
                        <div class="form-group">
                            <input type="text" class="form-control" maxlength="200" name="subject"
                                   placeholder="<?= e(__('Subject')) ?>" required>
                        </div>
                        <?php textbbcode('form', 'body'); ?>
                        <div class="mt-2">
                            <label><b><?= e(__('Add Attach')) ?></b></label>
                            <input type="file" name="file[]" multiple class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="ttbtn"
                                onclick="document.getElementById('postModal').classList.remove('open')">
                            <?= e(__('Close')) ?>
                        </button>
                        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- === /New topic modal === -->
<?php endif; ?>

<script>
// BBCode helper functions used by the textbbcode editor
function bbGetField(idOrName, formName) {
    let el = document.getElementById(idOrName);
    if (el) return el;

    if (formName && document.forms[formName] && document.forms[formName].elements[idOrName]) {
        return document.forms[formName].elements[idOrName];
    }

    el = document.querySelector('[name="' + idOrName + '"]');
    return el || null;
}

function bbInsert(id, open, close, formName) {
    const el = bbGetField(id, formName);
    if (!el) return;

    el.focus();
    const start = el.selectionStart ?? el.value.length;
    const end   = el.selectionEnd ?? el.value.length;
    const selected = el.value.substring(start, end);

    el.value = el.value.substring(0, start) + open + selected + close + el.value.substring(end);

    const pos = selected.length === 0
        ? start + open.length
        : start + open.length + selected.length + close.length;

    if (typeof el.selectionStart !== 'undefined') {
        el.selectionStart = el.selectionEnd = pos;
    }
}

function bbSmile(id, code, formName) {
    const el = bbGetField(id, formName);
    if (!el) return;

    el.focus();
    const start = el.selectionStart ?? el.value.length;
    const end   = el.selectionEnd ?? el.value.length;

    el.value = el.value.substring(0, start) + ' ' + code + ' ' + el.value.substring(end);

    if (typeof el.selectionStart !== 'undefined') {
        const pos = start + code.length + 2;
        el.selectionStart = el.selectionEnd = pos;
    }
}

function SmileIT(smile, form, text) {
    bbSmile(text, smile, form);
}
</script>
<?php
block_end();
theme_footer();