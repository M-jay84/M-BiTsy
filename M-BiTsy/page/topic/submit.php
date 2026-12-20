<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create a new forum topic and its first post.
 *
 * Route: /topic/submit/{forumid}
 */

use Backend\Libs\DB;
use Backend\Libs\Helpers\AttachmentsHelper;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();
$forumId     = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Request validation
// ------------------------------------------------------------------
if ($forumId < 1 || !is_post() || !csrf_verify()) {
    redirect('forum/view', __('Invalid Request'), 'info');
}

$subject = trim(input_string('subject'));
$body    = trim((string) ($_POST['body'] ?? ''));

if ($subject === '' || $body === '') {
    redirect('topic/view/' . $forumId, __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Forum must exist and be writable by this user
// ------------------------------------------------------------------
$forum = DB::run(
    'SELECT minclasswrite FROM forum_forums WHERE id = ?',
    [$forumId]
)->fetch(PDO::FETCH_ASSOC);

if (!$forum || (int) ($currentUser->class ?? 0) < (int) ($forum['minclasswrite'] ?? 0)) {
    redirect('forum/view', __('Forums Not Permit'), 'info');
}

// ------------------------------------------------------------------
// Insert topic
// ------------------------------------------------------------------
DB::run(
    'INSERT INTO forum_topics (userid, forumid, subject) VALUES (?, ?, ?)',
    [(int) $currentUser->id, $forumId, $subject]
);

$topicId = (int) DB::lastInsertId();

if ($topicId < 1) {
    redirect('topic/view/' . $forumId, __('Action Failed'), 'info');
}

// ------------------------------------------------------------------
// Insert first post and link it as lastpost
// ------------------------------------------------------------------
DB::run(
    'INSERT INTO forum_posts (topicid, userid, added, body) VALUES (?, ?, ?, ?)',
    [$topicId, (int) $currentUser->id, date('Y-m-d H:i:s'), $body]
);

$postId = (int) DB::lastInsertId();

DB::run(
    'UPDATE forum_topics SET lastpost = ? WHERE id = ?',
    [$postId, $topicId]
);

// ------------------------------------------------------------------
// Optional attachments
// ------------------------------------------------------------------
AttachmentsHelper::set_attachment([
    'topicid' => $topicId,
    'postid'  => $postId,
]);

// ------------------------------------------------------------------
// Shoutbox announcement
// ------------------------------------------------------------------
$msg = 'New Forum Topic: [url=' . URLROOT . '/post/view/' . $topicId . ']'
     . $subject . '[/url] posted by ' . ($currentUser->username ?? '');

DB::run(
    'INSERT INTO shoutbox (userid, date, user, message) VALUES (?, ?, ?, ?)',
    [0, date('Y-m-d H:i:s'), 'System', $msg]
);

redirect('post/view/' . $topicId, __('Success'), 'success');