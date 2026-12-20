<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a forum post (mod only).
 *
 * Route: /post/delete/{postId}/{confirm?}
 *
 * Refuses to delete the only remaining post in a topic.
 * Updates the topic’s lastpost after deletion.
 */

use Backend\Libs\DB;
use Backend\Libs\Helpers\AttachmentsHelper;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();
$postId      = (int) router_param(0, 0);
$sure        = (string) router_param(1, '');

// ------------------------------------------------------------------
// Basic validation
// ------------------------------------------------------------------
if ($postId < 1) {
    redirect('forum/view', __('Missing ID'), 'info');
}

if (
    ($currentUser->delete_forum ?? '') !== 'yes'
    && ($currentUser->delete_news ?? '') !== 'yes'
) {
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
        <p><?= e(__('Are You Sure Delete Post')) ?></p>
        <a class="ttbtn ttbtn-danger" href="<?= e(url("post/delete/{$postId}/1")) ?>">
            <?= e(__('Yes Delete')) ?>
        </a>
        <a class="ttbtn" href="javascript:history.back()"><?= e(__('Cancel')) ?></a>
    </div>
    <!-- === /Delete confirmation === -->

    <?php
    block_end();
    theme_footer();
    return;
}

// ------------------------------------------------------------------
// Confirmed deletion
// ------------------------------------------------------------------
$post = DB::run(
    'SELECT topicid FROM forum_posts WHERE id = ?',
    [$postId]
)->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    redirect('forum/view', __('Missing ID'), 'info');
}

$topicId = (int) $post['topicid'];

// Refuse to delete the only remaining post in the topic
$postCount = (int) DB::run(
    'SELECT COUNT(*) FROM forum_posts WHERE topicid = ?',
    [$topicId]
)->fetchColumn();

if ($postCount <= 1) {
    redirect('post/view/' . $topicId, __('Forums Del Post Only Post'), 'info');
}

// Delete the post
DB::run('DELETE FROM forum_posts WHERE id = ?', [$postId]);

// Clean up any attachments linked to this post/topic
AttachmentsHelper::deleteAll($topicId, true);

// Update topic lastpost pointer
$last = DB::run(
    'SELECT id FROM forum_posts WHERE topicid = ? ORDER BY id DESC LIMIT 1',
    [$topicId]
)->fetchColumn();

if ($last) {
    DB::run(
        'UPDATE forum_topics SET lastpost = ? WHERE id = ?',
        [(int) $last, $topicId]
    );
}

redirect('post/view/' . $topicId, __('Delete Complete'), 'success');