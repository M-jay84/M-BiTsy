<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Reply to a forum topic.
 *
 * Route: /post/submit/{topicId}
 *
 * Checks lock status and minclasswrite, then inserts the post
 * and optional attachments.
 */

use Backend\Libs\DB;
use Backend\Libs\Helpers\AttachmentsHelper;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();
$topicId     = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Request validation
// ------------------------------------------------------------------
if ($topicId < 1 || !is_post() || !csrf_verify()) {
    redirect('forum/view', __('Invalid Request'), 'info');
}

$body = trim((string) ($_POST['body'] ?? ''));

if ($body === '') {
    redirect('post/view/' . $topicId, __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Load topic + lock check
// ------------------------------------------------------------------
$topic = DB::run(
    'SELECT * FROM forum_topics WHERE id = ?',
    [$topicId]
)->fetch(PDO::FETCH_ASSOC);

if (!$topic) {
    redirect('forum/view', __('Missing ID'), 'info');
}

if (($topic['locked'] ?? '') === 'yes') {
    redirect('post/view/' . $topicId, __('Locked'), 'info');
}

// ------------------------------------------------------------------
// Forum write-permission check
// ------------------------------------------------------------------
$forum = DB::run(
    'SELECT minclasswrite FROM forum_forums WHERE id = ?',
    [(int) $topic['forumid']]
)->fetch(PDO::FETCH_ASSOC);

if (!$forum || (int) ($currentUser->class ?? 0) < (int) ($forum['minclasswrite'] ?? 0)) {
    redirect('forum/view', __('Forums Not Permit'), 'info');
}

// ------------------------------------------------------------------
// Insert post + optional attachments
// ------------------------------------------------------------------
DB::run(
    'INSERT INTO forum_posts (topicid, userid, added, body) VALUES (?, ?, ?, ?)',
    [$topicId, (int) $currentUser->id, date('Y-m-d H:i:s'), $body]
);

$postId = (int) DB::lastInsertId();

AttachmentsHelper::set_attachment([
    'topicid' => $topicId,
    'postid'  => $postId,
]);

// Update topic lastpost pointer
DB::run(
    'UPDATE forum_topics SET lastpost = ? WHERE id = ?',
    [$postId, $topicId]
);

redirect(
    'post/view/' . $topicId . '/last/#post' . $postId,
    __('Success'),
    'success'
);