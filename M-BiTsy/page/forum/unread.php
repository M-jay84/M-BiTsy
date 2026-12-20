<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * List topics the current user has not fully read.
 *
 * Respects forum read permissions (minclassread / guest_read).
 */

use Backend\Libs\DB;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();

$uid   = (int) $currentUser->id;
$class = (int) ($currentUser->class ?? 0);

// ------------------------------------------------------------------
// Fetch up to 25 unread topics the user is allowed to see
// ------------------------------------------------------------------
$forums = DB::run(
    'SELECT t.id AS topicid, t.subject, t.forumid, t.lastpost,
            f.name, f.minclassread, f.guest_read,
            r.lastpostread
     FROM forum_topics t
     JOIN forum_forums f ON f.id = t.forumid
     LEFT JOIN forum_readposts r ON r.topicid = t.id AND r.userid = ?
     WHERE (r.lastpostread IS NULL OR r.lastpostread < t.lastpost)
       AND (f.minclassread <= ? OR f.guest_read = \'yes\')
     ORDER BY t.lastpost DESC
     LIMIT 25',
    [$uid, $class]
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Forum'));
block_begin(__('Forum'));
render_flash();
ForumsHelper::forumheader(__('New Topics'));
?>

<!-- === Unread topics table === -->
<div class="p-3">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Read')) ?></th>
                    <th><?= e(__('Topic')) ?></th>
                    <th><?= e(__('Forum')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($forums as $row) : ?>
                <tr>
                    <td>
                        <i class="fa fa-file-text tticon-red" title="<?= e(__('Unread')) ?>"></i>
                    </td>
                    <td>
                        <a href="<?= e(url('post/view/' . (int) $row['topicid'] . '/last/#last')) ?>">
                            <b><?= e(stripslashes((string) $row['subject'])) ?></b>
                        </a>
                    </td>
                    <td>
                        <a href="<?= e(url('topic/view/' . (int) $row['forumid'])) ?>">
                            <b><?= e($row['name']) ?></b>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="text-center">
        <a class="ttbtn" href="<?= e(url('forum/markread/true')) ?>">
            <?= e(__('Mark All Read')) ?>
        </a>
    </p>
</div>
<!-- === /Unread topics table === -->

<?php
block_end();
theme_footer();