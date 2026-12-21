<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a forum and all of its topics/posts (staff only).
 *
 * Two-step confirmation:
 *  1. /forumcat/forumdelete/{id}
 *  2. /forumcat/forumdelete/{id}/sure
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\AttachmentsHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

$id   = (int) router_param(0, 0);
$sure = (string) router_param(1, '');

// ------------------------------------------------------------------
// Basic validation
// ------------------------------------------------------------------
if ($id < 1) {
    redirect('forumcat/admin', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Confirmation step
// ------------------------------------------------------------------
if ($sure !== 'sure') {
    theme_admin_header(__('Forums'));
    block_begin(__('Forums'));
    theme_admin_panel();
    render_flash();
    ?>

    <!-- === Delete confirmation === -->
    <p class="text-center">
        <?= e(__('Confirm Delete')) ?>
        <a href="<?= e(url("forumcat/forumdelete/{$id}/sure")) ?>">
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
$forum = DB::run(
    'SELECT * FROM forum_forums WHERE id = ?',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

if (!$forum) {
    redirect('forumcat/admin', __('Forum Invalid'), 'info');
}

// Cascade: topics → posts + readposts, then topics and forum
$topics = DB::run(
    'SELECT id FROM forum_topics WHERE forumid = ?',
    [$id]
)->fetchAll(PDO::FETCH_ASSOC);

foreach ($topics as $t) {
    $topicId = (int) $t['id'];
    // Remove topic attachments before deleting its posts.
    AttachmentsHelper::deleteAll($topicId);
    DB::run('DELETE FROM forum_posts WHERE topicid = ?', [$topicId]);
    DB::run('DELETE FROM forum_readposts WHERE topicid = ?', [$topicId]);
}

DB::run('DELETE FROM forum_topics WHERE forumid = ?', [$id]);
DB::run('DELETE FROM forum_forums WHERE id = ?', [$id]);

redirect('forumcat/admin', __('Delete Complete'), 'success');