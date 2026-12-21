<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a forum category and all of its forums/topics/posts (staff only).
 *
 * Two-step confirmation:
 *  1. /forumcat/catdelete/{id}
 *  2. /forumcat/catdelete/{id}/1
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\AttachmentsHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

$id     = (int) router_param(0, 0);
$action = (int) router_param(1, 0);

// ------------------------------------------------------------------
// Basic validation
// ------------------------------------------------------------------
if ($id < 1) {
    redirect('forumcat/admin', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Confirmation step
// ------------------------------------------------------------------
if ($action === 0) {
    theme_admin_header(__('Forums'));
    block_begin(__('Forums'));
    theme_admin_panel();
    render_flash();
    ?>

    <!-- === Delete confirmation === -->
    <p class="text-center">
        <?= e(__('Confirm Delete')) ?>
        <a href="<?= e(url("forumcat/catdelete/{$id}/1")) ?>">
            <?= e(__('Delete')) ?>
        </a>
    </p>
    <!-- === /Delete confirmation === -->

    <?php
    block_end();
    theme_admin_footer();
    return;
}

// ------------------------------------------------------------------
// Confirmed deletion
// ------------------------------------------------------------------
$cat = DB::run(
    'SELECT * FROM forumcats WHERE id = ?',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

if (!$cat) {
    redirect('forumcat/admin', __('Forum Invalid Cat'), 'info');
}

// Delete the category itself
DB::run('DELETE FROM forumcats WHERE id = ?', [$id]);

// Cascade: forums → topics → posts + readposts
$forums = DB::run(
    'SELECT id FROM forum_forums WHERE category = ?',
    [$id]
)->fetchAll(PDO::FETCH_ASSOC);

foreach ($forums as $row) {
    $forumId = (int) $row['id'];

    $topics = DB::run(
        'SELECT id FROM forum_topics WHERE forumid = ?',
        [$forumId]
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($topics as $arr) {
        $topicId = (int) $arr['id'];
        // Remove topic attachments before deleting its posts.
        AttachmentsHelper::deleteAll($topicId);
        DB::run('DELETE FROM forum_posts WHERE topicid = ?', [$topicId]);
        DB::run('DELETE FROM forum_readposts WHERE topicid = ?', [$topicId]);
    }

    DB::run('DELETE FROM forum_topics WHERE forumid = ?', [$forumId]);
    DB::run('DELETE FROM forum_forums WHERE id = ?', [$forumId]);
}

redirect('forumcat/admin', __('Delete Complete'), 'success');