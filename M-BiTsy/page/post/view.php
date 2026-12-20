<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Display a forum topic and its posts.
 *
 * Route: /post/view/{topicId}
 *
 * - Access-controlled via forum minclassread / guest_read
 * - Tracks views and last-read post
 * - Supports reply, edit, report, and staff mod options
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\AttachmentsHelper;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();
$topicId     = (int) router_param(0, 0);

if ($topicId < 1) {
    redirect('forum/view', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Topic
// ------------------------------------------------------------------
$topic = DB::run(
    'SELECT * FROM forum_topics WHERE id = ?',
    [$topicId]
)->fetch(PDO::FETCH_ASSOC);

if (!$topic) {
    redirect('forum/view', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Forum + access check
// ------------------------------------------------------------------
$forum = DB::run(
    'SELECT f.*, c.name AS cat_name
     FROM forum_forums f
     LEFT JOIN forumcats c ON c.id = f.category
     WHERE f.id = ?',
    [(int) $topic['forumid']]
)->fetch(PDO::FETCH_ASSOC);

if (
    !$forum
    || (
        (int) ($currentUser->class ?? 0) < (int) ($forum['minclassread'] ?? 0)
        && ($forum['guest_read'] ?? '') === 'no'
    )
) {
    redirect('forum/view', __('No Permission'), 'info');
}

$mayPost = (int) ($currentUser->class ?? 0) >= (int) ($forum['minclasswrite'] ?? 0);
$locked  = ($topic['locked'] ?? '') === 'yes';

// ------------------------------------------------------------------
// View counter (once per session)
// ------------------------------------------------------------------
$viewKey = 'f_' . $topicId;

if (empty($_SESSION[$viewKey])) {
    DB::run('UPDATE forum_topics SET views = views + 1 WHERE id = ?', [$topicId]);
    $_SESSION[$viewKey] = 1;
}

// ------------------------------------------------------------------
// Pagination + posts
// ------------------------------------------------------------------
$count = (int) DB::run(
    'SELECT COUNT(*) FROM forum_posts WHERE topicid = ?',
    [$topicId]
)->fetchColumn();

[$pager, $limit] = pagination(15, $count, url('post/view/' . $topicId) . '?');

$posts = DB::run(
    "SELECT * FROM forum_posts WHERE topicid = ? ORDER BY id ASC $limit",
    [$topicId]
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// Read tracking
// ------------------------------------------------------------------
$lastPostRead = null;

if (!empty($currentUser->id)) {
    $lastPostRead = DB::run(
        'SELECT lastpostread FROM forum_readposts WHERE userid = ? AND topicid = ?',
        [(int) $currentUser->id, $topicId]
    )->fetchColumn();

    if (!$lastPostRead) {
        DB::run(
            'INSERT INTO forum_readposts (userid, topicid) VALUES (?, ?)',
            [(int) $currentUser->id, $topicId]
        );
    }
}

$canMod = ($currentUser->edit_forum ?? '') === 'yes'
       || ($currentUser->delete_forum ?? '') === 'yes'
       || ($currentUser->delete_news ?? '') === 'yes';

// ------------------------------------------------------------------
// Batch-load poster profiles and post counts
// ------------------------------------------------------------------
$userIds = array_values(array_unique(array_map(
    static fn($p) => (int) $p['userid'],
    $posts
)));

$posters    = [];
$postCounts = [];

if ($userIds !== []) {
    $placeholders = implode(',', array_fill(0, count($userIds), '?'));

    $rows = DB::run(
        "SELECT id, username, avatar, title, signature, uploaded, downloaded, privacy, donated
         FROM users WHERE id IN ($placeholders)",
        $userIds
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $u) {
        $posters[(int) $u['id']] = $u;
    }

    $counts = DB::run(
        "SELECT userid, COUNT(*) AS c
         FROM forum_posts
         WHERE userid IN ($placeholders)
         GROUP BY userid",
        $userIds
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($counts as $c) {
        $postCounts[(int) $c['userid']] = (int) $c['c'];
    }
}

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
$subject = stripslashes($topic['subject'] ?? __('Forum'));

theme_header($subject);
block_begin($subject);
render_flash();

// Breadcrumb: Forum / Category / Forum Name
$breadcrumb = '<a href="' . e(url('forum/view')) . '">' . e(__('Forum')) . '</a>';

if (!empty($forum['cat_name'])) {
    $breadcrumb .= ' / ' . e($forum['cat_name']);
}

$breadcrumb .= ' / <a href="' . e(url('topic/view/' . (int) $topic['forumid'])) . '">'
             . e($forum['name'] ?? '') . '</a>';

ForumsHelper::forumheader($breadcrumb);
?>

<!-- === Reply / locked indicator === -->
<div class="text-end mb-3">
    <?php if (!$locked && $mayPost) : ?>
        <a href="#" class="ttbtn"
           onclick="document.getElementById('postModal').classList.add('open'); return false;">
            <?= e(__('Reply')) ?>
        </a>
    <?php elseif ($locked) : ?>
        <b><?= e(__('Locked')) ?></b>
    <?php endif; ?>
</div>
<!-- === /Reply / locked indicator === -->

<?= $pager ?>

<?php
$pn = 0;
$pc = count($posts);

foreach ($posts as $row) :
    $pn++;
    $postId = (int) $row['id'];

    // Mark the last post on this page as read
    if ($pn === $pc && Auth::check() && $postId > (int) ($lastPostRead ?? 0)) {
        DB::run(
            'UPDATE forum_readposts SET lastpostread = ? WHERE userid = ? AND topicid = ?',
            [$postId, (int) $currentUser->id, $topicId]
        );
    }

    $uid = (int) $row['userid'];
    $u   = $posters[$uid] ?? null;

    $avatar = !empty($u['avatar'])
        ? data_uri(AVATAR_PATH . '/' . $u['avatar'])
        : url('storage/theme/default/images/misc/default_avatar.webp');

    $hideStats  = !$u || (($u['privacy'] ?? '') === 'strong' && !Auth::isStaff());
    $uploaded   = $hideStats ? '---' : mksize($u['uploaded'] ?? 0);
    $downloaded = $hideStats ? '---' : mksize($u['downloaded'] ?? 0);
    $ratio      = $hideStats
        ? '---'
        : ((($u['downloaded'] ?? 0) > 0)
            ? number_format(($u['uploaded'] ?? 0) / $u['downloaded'], 1)
            : '---');

    $postCount = $postCounts[$uid] ?? 0;
    $signature = !empty($u['signature']) ? format_comment($u['signature']) : '';
    $body      = format_comment($row['body'] ?? '');
    ?>

    <!-- === Post #<?= $postId ?> === -->
    <a id="post<?= $postId ?>"></a>
    <?php if ($pn === $pc) : ?><a name="last"></a><?php endif; ?>

    <div class="comment-item border-box">
        <div class="comment-header">
            <b><?= $u ? coloredname($uid) : e(__('Unknown User')) ?></b>
            <span>
                <?= e(__('Posted')) ?>:
                <?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?>
            </span>
        </div>

         <div class="comment-side">
            <img src="<?= e($avatar) ?>" alt="" class="rounded mb-2" style="max-width:100px;"><br>
            <small>
                <?= e(__('Uploaded')) ?>: <?= e($uploaded) ?><br>
                <?= e(__('Downloaded')) ?>: <?= e($downloaded) ?><br>
                <?= e(__('Posts')) ?>:
                <a href="<?= e(url('post/user/' . $uid)) ?>"><?= $postCount ?></a><br>
                <?= e(__('Ratio')) ?>: <?= e((string) $ratio) ?>
            </small>
        </div>
        <!-- === /Sidebar === -->

        <!-- === Body === -->
        <div class="comment-body">
            <?= $body ?>
            <?php
            $attachments = AttachmentsHelper::getAttachments($postId);
            if ($attachments !== []) :
            ?>
                <!-- === Attachments === -->
                <div class="attachments mt-3">
                    <?php foreach ($attachments as $att) :
                        $downloadUrl = url(
                            'attachment/download/' .
                            $att['id'] . '/' .
                            rawurlencode($att['file_hash'])
                        );
                        ?>
                        <div class="mb-2">
                             <b><?= e($att['filename']) ?></b><br>

                            <?php if ($att['is_image'] && $att['has_data']) : ?>
                                <a href="<?= e($downloadUrl) ?>" target="_blank">
                                    <img
                                        src="<?= e(data_uri($att['data_path'])) ?>"
                                        alt="<?= e($att['filename']) ?>"
                                        class="attachment-preview"
                                        loading="lazy"
                                        >
                                </a>
                            <?php elseif ($att['has_data']) : ?>
                                <a class="ttbtn" href="<?= e($downloadUrl) ?>">
                                    <?= e(__('Download')) ?>
                                </a>
                            <?php else : ?>
                                <span class="text-muted">File missing</span>
                            <?php endif; ?>
                        </div>
                     <?php endforeach; ?>
                </div>
                <!-- === /Attachments === -->
            <?php endif; ?>

            <?php if ($signature !== '') : ?>
                <hr>
                <div class="text-center small"><?= $signature ?></div>
            <?php endif; ?>

            <?php if (!empty($row['editedby'])) : ?>
                <div class="mt-3 small text-muted">
                    <i>
                        Last edited by <?= coloredname((int) $row['editedby']) ?>
                        on <?= e(date('j F y', strtotime(user_timezone_date($row['editedat'] ?? '')))) ?>
                    </i>
                </div>
            <?php endif; ?>
            <!-- === /Body === -->
        </div>

            <!-- === Post action icons === -->
            <?php if (Auth::check()) : ?>
                <div class="comment-actions">
                    <a href="<?= e(url('profile/view/' . $uid)) ?>"><i class="fa fa-user"></i></a>
                    <a href="<?= e(url('message/create/' . $uid)) ?>"><i class="fa fa-comment"></i></a>
                    <a href="javascript:;" class="reportAttr" data-id="<?= $postId ?>">
                        <i class="fa fa-flag"></i>
                    </a>
                    <a href="#"><i class="fa fa-arrow-up"></i></a>

                    <?php if ((int) $currentUser->id !== $uid) : ?>
                        <a href="<?= e(url('like/submit/' . $postId . '/thanksforum')) ?>">
                            <i class="fa fa-thumbs-up"></i>
                        </a>
                    <?php endif; ?>

                    <?php if ((int) $currentUser->id === $uid || $canMod) : ?>
                        <a href="#"
                           onclick="document.getElementById('editModal<?= $postId ?>').classList.add('open'); return false;">
                            <i class="fa fa-edit"></i>
                        </a>
                    <?php endif; ?>

                    <?php if ($canMod) : ?>
                        <a href="<?= e(url('post/delete/' . $postId)) ?>">
                            <i class="fa fa-trash tticon-red"></i>
                        </a>
                    <?php endif; ?>

                    <?php if (!$locked && $mayPost) : ?>
                        <a href="#"
                           onclick="document.getElementById('postModal').classList.add('open'); return false;">
                            <i class="fa fa-reply"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <!-- === /Post action icons === -->
        </div>
    <!-- === /Post #<?= $postId ?> === -->

    <!-- === Edit modal for this post === -->
    <?php if (Auth::check() && ((int) $currentUser->id === $uid || $canMod)) : ?>
        <form method="post" name="editForm<?= $postId ?>" action="<?= e(url('post/edit')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="modal" id="editModal<?= $postId ?>">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-body">
                            <input type="hidden" name="postid" value="<?= $postId ?>">
                            <?php textbbcode(
                                'editForm' . $postId, 'body', (string) ($row['body'] ?? ''), 'edit_body_' . $postId
                            ); ?>

                            <?php
                            $existingAttachments = AttachmentsHelper::getAttachments((int) $postId);
                            ?>

                            <?php if ($existingAttachments !== []) : ?>
                                <div class="form-group">
                                    <label><strong><?= e(__('Existing Attachments')) ?></strong></label>

                                    <?php foreach ($existingAttachments as $attachment) : ?>
                                        <div class="d-flex justify-content-between align-items-center border rounded p-2 mb-2">

                                            <span>
                                                <?= e($attachment['filename']) ?>
                                                <small class="text-muted">
                                                    (<?= e(mksize($attachment['file_size'])) ?>)
                                                </small>

                                                <?php if (!$attachment['has_data']) : ?>
                                                    <small class="text-danger">
                                                        <?= e(__('File missing')) ?>
                                                    </small>
                                                <?php endif; ?>
                                            </span>

                                            <label class="text-danger mb-0">
                                                <input
                                                    type="checkbox"
                                                    name="delete_attachments[]"
                                                    value="<?= (int) $attachment['id'] ?>"
                                                >
                                                <?= e(__('Delete')) ?>
                                            </label>

                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="mt-2">
                                <label><?= e(__('Add Attachment')) ?></label>
                                <input type="file" name="file[]" multiple class="form-control">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="ttbtn"
                                    onclick="document.getElementById('editModal<?= $postId ?>').classList.remove('open')">
                                <?= e(__('Close')) ?>
                            </button>
                            <button type="submit" class="ttbtn"><?= e(__('Save')) ?></button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
    <!-- === /Edit modal for this post === -->

<?php endforeach; ?>

<?= $pager ?>

<!-- === Reply modal === -->
<?php if (!$locked && $mayPost) : ?>
    <form method="post" name="postForm" action="<?= e(url('post/submit/' . $topicId)) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal" id="postModal">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-body">
                        <?php textbbcode('postForm', 'body', '', 'reply_body'); ?>
                        <div class="mt-2">
                            <label><?= e(__('Add Attachment')) ?></label>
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
<?php endif; ?>
<!-- === /Reply modal === -->

<!-- === Report modal === -->
<form method="post" action="<?= e(url('report/submit')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="reportModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <p class="text-center"><?= e(__('Are You Sure Report')) ?></p>
                    <input type="hidden" name="id" id="id" value="">
                    <input type="hidden" name="type" value="forum">
                    <input type="text" name="reason" class="form-control"
                           placeholder="<?= e(__('Reason')) ?>" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('reportModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Report')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Report modal === -->

<script>
// Wire up report icons to open the report modal with the correct post id
document.querySelectorAll('.reportAttr').forEach(function (el) {
    el.addEventListener('click', function () {
        document.getElementById('id').value = this.dataset.id || '';
        document.getElementById('reportModal').classList.add('open');
    });
});
</script>

<!-- === Moderator options === -->
<?php if ($canMod) : ?>
    <div class="border-box rounded p-3 mt-4">
        <p class="text-center mb-3"><b><?= e(__('Forums Mod Options')) ?></b></p>

        <!-- Rename topic -->
        <form method="post" action="<?= e(url('topic/rename/' . $topicId)) ?>" class="mb-4">
            <?= csrf_field() ?>
            <label><?= e(__('Rename')) ?></label>
            <input type="text" name="subject" class="form-control mb-2"
                   value="<?= e(stripslashes($topic['subject'] ?? '')) ?>" required>
            <div class="text-center">
                <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
            </div>
        </form>

        <!-- Move topic -->
        <form method="post" action="<?= e(url('topic/move/' . $topicId)) ?>" class="mb-4">
            <?= csrf_field() ?>
            <label><?= e(__('Move')) ?></label>
            <select name="forumid" class="form-control mb-2" required>
                <?php
                $forums = DB::run(
                    'SELECT id, name, minclasswrite FROM forum_forums ORDER BY name'
                )->fetchAll(PDO::FETCH_ASSOC);

                foreach ($forums as $f) {
                    if ((int) $f['id'] === (int) $topic['forumid']) {
                        continue;
                    }
                    if ((int) ($currentUser->class ?? 0) < (int) ($f['minclasswrite'] ?? 0)) {
                        continue;
                    }
                    echo '<option value="' . (int) $f['id'] . '">' . e($f['name']) . '</option>';
                }
                ?>
            </select>
            <div class="text-center">
                <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
            </div>
        </form><br>

        <!-- Lock / sticky / delete shortcuts -->
        <div class="text-center">
            <?php if ($locked) : ?>
                <?= e(__('Locked')) ?>:
                <a href="<?= e(url("topic/action/{$topic['forumid']}/{$topicId}/unlock")) ?>">
                    <i class="fa fa-unlock tticon-red"></i>
                </a>
            <?php else : ?>
                <?= e(__('Locked')) ?>:
                <a href="<?= e(url("topic/action/{$topic['forumid']}/{$topicId}/lock")) ?>">
                    <i class="fa fa-lock"></i>
                </a>
            <?php endif; ?>

            &nbsp;&nbsp;

            <?php if (($topic['sticky'] ?? '') === 'yes') : ?>
                <?= e(__('Sticky')) ?>:
                <a href="<?= e(url("topic/action/{$topic['forumid']}/{$topicId}/unsticky")) ?>">
                    <i class="fa fa-exclamation tticon-red"></i>
                </a>
            <?php else : ?>
                <?= e(__('Sticky')) ?>:
                <a href="<?= e(url("topic/action/{$topic['forumid']}/{$topicId}/sticky")) ?>">
                    <i class="fa fa-exclamation"></i>
                </a>
            <?php endif; ?>

            &nbsp;&nbsp;

            <?= e(__('Delete')) ?>:
            <a href="<?= e(url('topic/delete/' . $topicId)) ?>">
                <i class="fa fa-trash tticon-red"></i>
            </a>
        </div>
    </div>
<?php endif; ?>
<!-- === /Moderator options === -->

<?php
block_end();
theme_footer();