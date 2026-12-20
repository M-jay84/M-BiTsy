<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Moderator topic actions: sticky / unsticky / lock / unlock.
 *
 * Route: /topic/action/{forumid}/{topicid}/{type}
 */

use Backend\Libs\DB;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();

$forumId = (int) router_param(0, 0);
$topicId = (int) router_param(1, 0);
$type    = (string) router_param(2, '');

// ------------------------------------------------------------------
// Basic validation
// ------------------------------------------------------------------
if ($forumId < 1 || $topicId < 1 || $type === '') {
    redirect('forum/view', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Permission check (moderator tools)
// ------------------------------------------------------------------
if (
    ($currentUser->edit_forum ?? '') !== 'yes'
    && ($currentUser->delete_forum ?? '') !== 'yes'
    && ($currentUser->delete_news ?? '') !== 'yes'
) {
    redirect('topic/view/' . $forumId, __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Map action type → column / value
// ------------------------------------------------------------------
$map = [
    'sticky'   => ['sticky', 'yes'],
    'unsticky' => ['sticky', 'no'],
    'lock'     => ['locked', 'yes'],
    'unlock'   => ['locked', 'no'],
];

if (!isset($map[$type])) {
    redirect('topic/view/' . $forumId, __('Action Failed'), 'info');
}

[$column, $value] = $map[$type];

// Extra safety: only allow the two known columns
if (!in_array($column, ['sticky', 'locked'], true)) {
    redirect('topic/view/' . $forumId, __('Action Failed'), 'info');
}

// ------------------------------------------------------------------
// Apply the change
// ------------------------------------------------------------------
DB::run(
    "UPDATE forum_topics SET `$column` = ? WHERE id = ?",
    [$value, $topicId]
);

redirect('topic/view/' . $forumId, __('Success'), 'success');