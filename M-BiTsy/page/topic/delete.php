<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a forum topic and all related posts / attachments.
 *
 * Route: /topic/delete/{topicid}/{sure?}
 */

use Backend\Libs\DB;
use Backend\Libs\Helpers\AttachmentsHelper;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();
$topicId     = (int) router_param(0, 0);
$sure        = (string) router_param(1, '');

// ------------------------------------------------------------------
// Basic validation
// ------------------------------------------------------------------
if ($topicId < 1) {
    redirect('forum/view', __('Nothing Found'), 'info');
}

$canDelete = ($currentUser->delete_forum ?? '') === 'yes'
          || ($currentUser->delete_news ?? '') === 'yes';

if (!$canDelete) {
    redirect('forum/view', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Confirmation step
// ------------------------------------------------------------------
if ($sure !== '1') {
    theme_header(__('Forum'));
    block_begin(__('Forum'));
    ?>
    <!-- === Delete confirmation === -->
    <div class="p-4 text-center">
        <p><?= __('Are you sure you want to delete this topic?') ?></p>
        <a class="ttbtn ttbtn-danger" href="<?= e(url("topic/delete/{$topicId}/1")) ?>">Yes, Delete</a>
        <a class="ttbtn" href="<?= e(url('forum/view')) ?>">(<?= __('Cancel') ?>)</a>
    </div>
    <!-- === /Delete confirmation === -->
    <?php
    block_end();
    theme_footer();
    return;
}

// ------------------------------------------------------------------
// Confirmed: delete topic + posts + read markers + attachments
// ------------------------------------------------------------------
$forumId = (int) DB::run(
    'SELECT forumid FROM forum_topics WHERE id = ?',
    [$topicId]
)->fetchColumn();

// Remove all topic attachments before deleting posts.
AttachmentsHelper::deleteAll($topicId);

DB::run('DELETE FROM forum_topics WHERE id = ?', [$topicId]);
DB::run('DELETE FROM forum_posts WHERE topicid = ?', [$topicId]);
DB::run('DELETE FROM forum_readposts WHERE topicid = ?', [$topicId]);

redirect(
    $forumId > 0 ? 'topic/view/' . $forumId : 'forum/view',
    __('Delete Complete'),
    'success'
);