<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Edit an existing forum post.
 *
 * Allowed for the post author or users with forum mod permissions.
 */

use Backend\Libs\DB;
use Backend\Libs\Helpers\AttachmentsHelper;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();

// ------------------------------------------------------------------
// Request validation
// ------------------------------------------------------------------
if (!is_post() || !csrf_verify()) {
    redirect('forum/view', __('Invalid Request'), 'info');
}

$postId = input_int('postid', 0);
$body   = trim((string) ($_POST['body'] ?? ''));

if ($postId < 1 || $body === '') {
    redirect('forum/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Load post + permission check
// ------------------------------------------------------------------
$post = DB::run(
    'SELECT * FROM forum_posts WHERE id = ?',
    [$postId]
)->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    redirect('forum/view', __('Missing ID'), 'info');
}

$canEdit = (int) $currentUser->id === (int) $post['userid']
        || ($currentUser->edit_forum ?? '') === 'yes'
        || ($currentUser->delete_forum ?? '') === 'yes'
        || ($currentUser->delete_news ?? '') === 'yes';

if (!$canEdit) {
    redirect('forum/view', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Update post content
// ------------------------------------------------------------------
DB::run(
    'UPDATE forum_posts SET body = ?, editedat = ?, editedby = ? WHERE id = ?',
    [$body, date('Y-m-d H:i:s'), (int) $currentUser->id, $postId]
);

// ------------------------------------------------------------------
// Delete selected existing attachments
// ------------------------------------------------------------------
$deleteAttachments = $_POST['delete_attachments'] ?? [];

if (is_array($deleteAttachments) && $deleteAttachments !== []) {
    AttachmentsHelper::deleteSelected(
        $deleteAttachments,
        $postId
    );
}

// ------------------------------------------------------------------
// Add any newly uploaded attachments
// ------------------------------------------------------------------
AttachmentsHelper::set_attachment([
    'topicid' => (int) $post['topicid'],
    'postid'  => $postId,
]);

redirect(
    'post/view/' . (int) $post['topicid'] . '#post' . $postId,
    __('Update Complete'),
    'success'
);