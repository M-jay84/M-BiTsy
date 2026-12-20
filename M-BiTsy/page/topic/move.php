<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Move a topic to another forum (moderator).
 *
 * Route: /topic/move/{topicid}
 */

use Backend\Libs\DB;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();
$topicId     = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Request validation
// ------------------------------------------------------------------
if ($topicId < 1 || !is_post() || !csrf_verify()) {
    redirect('forum/view', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Permission check
// ------------------------------------------------------------------
if (
    ($currentUser->edit_forum ?? '') !== 'yes'
    && ($currentUser->delete_forum ?? '') !== 'yes'
    && ($currentUser->delete_news ?? '') !== 'yes'
) {
    redirect('forum/view', __('No Permission'), 'info');
}

$newForumId = input_int('forumid', 0);

if ($newForumId < 1) {
    redirect('forum/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Target forum must exist and be writable by this user
// ------------------------------------------------------------------
$target = DB::run(
    'SELECT minclasswrite FROM forum_forums WHERE id = ?',
    [$newForumId]
)->fetch(PDO::FETCH_ASSOC);

if (!$target) {
    redirect('forum/view', __('Nothing Found'), 'info');
}

if ((int) ($currentUser->class ?? 0) < (int) ($target['minclasswrite'] ?? 0)) {
    redirect('forum/view', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Load current topic
// ------------------------------------------------------------------
$topic = DB::run(
    'SELECT forumid FROM forum_topics WHERE id = ?',
    [$topicId]
)->fetch(PDO::FETCH_ASSOC);

if (!$topic) {
    redirect('forum/view', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Move only if the forum actually changes
// ------------------------------------------------------------------
if ((int) $topic['forumid'] !== $newForumId) {
    DB::run(
        'UPDATE forum_topics SET forumid = ?, moved = ? WHERE id = ?',
        [$newForumId, 'yes', $topicId]
    );
}

redirect('topic/view/' . $newForumId, __('Success'), 'success');