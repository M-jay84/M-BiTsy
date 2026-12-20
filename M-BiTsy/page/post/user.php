<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * List a user’s forum posts.
 *
 * Route: /post/user/{userId}
 *
 * Requires view_users permission (or viewing own posts).
 */

use Backend\Libs\DB;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();
$id          = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if ($id < 1) {
    redirect('forum/view', __('Missing ID'), 'info');
}

if (($currentUser->view_users ?? '') !== 'yes' && (int) $currentUser->id !== $id) {
    redirect('home', __('No User View'), 'info');
}

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    'SELECT COUNT(*) FROM forum_posts WHERE userid = ?',
    [$id]
)->fetchColumn();

[$pager, $limit] = pagination(20, $count, url('post/user/' . $id) . '?');

// ------------------------------------------------------------------
// Fetch posts with topic/forum info
// ------------------------------------------------------------------
$posts = DB::run(
    "SELECT p.*, t.subject, t.forumid, f.name AS forum_name
     FROM forum_posts p
     LEFT JOIN forum_topics t ON t.id = p.topicid
     LEFT JOIN forum_forums f ON f.id = t.forumid
     WHERE p.userid = ?
     ORDER BY p.added DESC
     $limit",
    [$id]
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('User Posts'));
block_begin(__('User Posts'));
render_flash();
?>

<!-- === Profile link === -->
<p class="text-center mb-3">
    <a href="<?= e(url('profile/view/' . $id)) ?>" class="ttbtn">
        <?= e(__('Go To Profile')) ?>
    </a>
</p>
<!-- === /Profile link === -->

<!-- === Post list === -->
<?php foreach ($posts as $row) : ?>
    <div class="border-box rounded p-3 mb-3">
        <div class="mb-2">
            <a href="<?= e(url('post/view/' . (int) $row['topicid'] . '#post' . (int) $row['id'])) ?>">
                <b><?= e(stripslashes($row['subject'] ?? '')) ?></b>
            </a>
            <span class="text-muted small">
                — <?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?>
                in
                <a href="<?= e(url('topic/view/' . (int) $row['forumid'])) ?>">
                    <?= e($row['forum_name'] ?? '') ?>
                </a>
            </span>
        </div>
        <div>
            <?= format_comment($row['body'] ?? '') ?>
        </div>
    </div>
<?php endforeach; ?>
<!-- === /Post list === -->

<?= $pager ?>

<?php
block_end();
theme_footer();