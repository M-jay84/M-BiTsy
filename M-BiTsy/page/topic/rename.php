<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Rename a forum topic (moderator).
 *
 * Route: /topic/rename/{topicid}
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

$subject = trim(input_string('subject'));

if ($subject === '') {
    redirect('forum/view', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Load topic
// ------------------------------------------------------------------
$topic = DB::run(
    'SELECT id, forumid FROM forum_topics WHERE id = ?',
    [$topicId]
)->fetch(PDO::FETCH_ASSOC);

if (!$topic) {
    redirect('forum/view', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Apply rename
// ------------------------------------------------------------------
DB::run(
    'UPDATE forum_topics SET subject = ? WHERE id = ?',
    [$subject, $topicId]
);

redirect('post/view/' . $topicId, __('Name Updated'), 'success');