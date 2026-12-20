<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Forum index – categories, forums, topic/post counts, and last post.
 *
 * Requires forum access via ForumsHelper::forum_guard().
 */

use Backend\Libs\DB;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();
$uid         = (int) ($currentUser->id ?? 0);

// ------------------------------------------------------------------
// Categories
// ------------------------------------------------------------------
$cats = DB::run(
    'SELECT * FROM forumcats ORDER BY sort, id'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// Forums + topic/post counts
// ------------------------------------------------------------------
$forums = DB::run(
    'SELECT f.*,
            COUNT(DISTINCT t.id) AS topic_count,
            COUNT(p.id)          AS post_count
     FROM forum_forums f
     LEFT JOIN forum_topics t ON t.forumid = f.id
     LEFT JOIN forum_posts  p ON p.topicid = t.id
     GROUP BY f.id
     ORDER BY f.category, f.sort, f.name'
)->fetchAll(PDO::FETCH_ASSOC);

$forumsByCat = [];

foreach ($forums as $f) {
    $forumsByCat[(int) $f['category']][] = $f;
}

// ------------------------------------------------------------------
// Latest post per forum
// ------------------------------------------------------------------
$latest = DB::run(
    'SELECT p.id AS lastpostid, p.topicid, p.userid, p.added,
            t.subject, t.forumid
     FROM forum_posts p
     JOIN forum_topics t ON t.id = p.topicid
     JOIN (
         SELECT t2.forumid, MAX(p2.id) AS maxid
         FROM forum_posts p2
         JOIN forum_topics t2 ON t2.id = p2.topicid
         GROUP BY t2.forumid
     ) x ON x.maxid = p.id'
)->fetchAll(PDO::FETCH_ASSOC);

$lastByForum = [];
$topicIds    = [];

foreach ($latest as $row) {
    $lastByForum[(int) $row['forumid']] = $row;
    $topicIds[] = (int) $row['topicid'];
}

// ------------------------------------------------------------------
// Which of those topics has the current user already read?
// ------------------------------------------------------------------
$readTopics = [];

if ($uid > 0 && $topicIds !== []) {
    $placeholders = implode(',', array_fill(0, count($topicIds), '?'));

    $read = DB::run(
        "SELECT topicid
         FROM forum_readposts
         WHERE userid = ? AND topicid IN ($placeholders)",
        array_merge([$uid], $topicIds)
    )->fetchAll(PDO::FETCH_COLUMN);

    $readTopics = array_flip($read);
}

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Forum'));
block_begin(__('Forum'));
render_flash();
ForumsHelper::forumheader();
ForumsHelper::latestforumposts();

foreach ($cats as $cat) :
    $cid       = (int) $cat['id'];
    $catForums = $forumsByCat[$cid] ?? [];

    if ($catForums === []) {
        continue;
    }
    ?>
    <!-- === Category: <?= e($cat['name']) ?> === -->
    <div class="table-responsive tt_block">
        <table class="table tt_table">
            <thead class="tt_blockhead">
                <tr>
                    <th><?= e($cat['name']) ?></th>
                    <th><?= e(__('Topics')) ?></th>
                    <th><?= e(__('Posts')) ?></th>
                    <th><?= e(__('Last')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($catForums as $forum) :
                $fid  = (int) $forum['id'];
                $last = $lastByForum[$fid] ?? null;

                if ($last) {
                    $topicId = (int) $last['topicid'];
                    $isRead  = isset($readTopics[$topicId]);

                    $img = $isRead
                        ? '<i class="fa fa-file-text" title="' . e(__('Read')) . '"></i>'
                        : '<i class="fa fa-file-text tticon-red" title="' . e(__('UnRead')) . '"></i>';

                    $lastPost = '<small><a href="' . e(url("post/view/{$topicId}/last/#last")) . '"><b>'
                              . e(CutName(htmlspecialchars(stripslashes($last['subject'])), 10))
                              . '</b></a> by ' . coloredname((int) $last['userid'])
                              . '<br>' . date('j F y', strtotime(user_timezone_date($last['added']))) . '</small>';
                } else {
                    $img      = '<i class="fa fa-folder"></i>';
                    $lastPost = '<span class="small">' . e(__('No Posts')) . '</span>';
                }
                ?>
                <tr>
                    <td>
                        <?= $img ?>
                        <a href="<?= e(url('topic/view/' . $fid)) ?>">
                            <b><?= e($forum['name']) ?></b>
                        </a><br>
                        <small>- <?= format_comment((string) ($forum['description'] ?? '')) ?></small>
                    </td>
                    <td><?= (int) $forum['topic_count'] ?></td>
                    <td><?= (int) $forum['post_count'] ?></td>
                    <td><?= $lastPost ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <!-- === /Category: <?= e($cat['name']) ?> === -->
<?php endforeach; ?>

<!-- === Legend === -->
<div class="rounded p-2">
    <i class="fa fa-file-text tticon-red"></i> <?= e(__('New Post')) ?> &nbsp;
    <i class="fa fa-file-text"></i> <?= e(__('Read')) ?> &nbsp;
    <i class="fa fa-lock"></i> <?= e(__('Locked')) ?> &nbsp;
    <i class="fa fa-exclamation"></i> <?= e(__('Sticky')) ?>
</div>
<!-- === /Legend === -->

<?php
block_end();
theme_footer();