<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Mark all forum topics as read for the current user.
 *
 * Route: /forum/markread/true
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();

// ------------------------------------------------------------------
// Access check
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('forum/unread', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Walk every topic and ensure the user’s read pointer is up to date
// ------------------------------------------------------------------
$userid = (int) Auth::id();
$topics = DB::run('SELECT id, lastpost FROM forum_topics');

foreach ($topics as $arr) {
    $topicId = (int) $arr['id'];
    $postId  = (int) $arr['lastpost'];

    $existing = DB::run(
        'SELECT id, lastpostread
         FROM forum_readposts
         WHERE userid = ? AND topicid = ?',
        [$userid, $topicId]
    )->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        // No read record yet – create one at the latest post
        DB::run(
            'INSERT INTO forum_readposts (userid, topicid, lastpostread)
             VALUES (?, ?, ?)',
            [$userid, $topicId, $postId]
        );
    } elseif ((int) $existing['lastpostread'] < $postId) {
        // Read pointer is behind – advance it
        DB::run(
            'UPDATE forum_readposts SET lastpostread = ? WHERE id = ?',
            [$postId, $existing['id']]
        );
    }
}

redirect('forum/unread', __('Action Complete'), 'success');