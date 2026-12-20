<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Forum search.
 *
 * - Default: search topic subjects only
 * - type=deep: search subject + post body
 *
 * Route: /forum/search?keywords=...&type=deep
 */

use Backend\Libs\DB;
use Backend\Libs\Helpers\ForumsHelper;

$currentUser = ForumsHelper::forum_guard();

// ------------------------------------------------------------------
// Collect search parameters
// ------------------------------------------------------------------
$keywords = trim((string) get('keywords', ''));
$type     = (string) get('type', ''); // "deep" or empty

$results = [];
$pager   = '';

// ------------------------------------------------------------------
// Run the search when keywords are present
// ------------------------------------------------------------------
if ($keywords !== '') {
    $like = '%' . $keywords . '%';

    if ($type === 'deep') {
        // Search in post body + subject
        $count = (int) DB::run(
            'SELECT COUNT(*)
             FROM forum_posts p
             JOIN forum_topics t ON t.id = p.topicid
             JOIN forum_forums f ON f.id = t.forumid
             WHERE t.subject LIKE ? OR p.body LIKE ?',
            [$like, $like]
        )->fetchColumn();

        [$pager, $limit] = pagination(
            30,
            $count,
            url('forum/search') . '?keywords=' . rawurlencode($keywords) . '&type=deep&'
        );

        $results = DB::run(
            "SELECT p.id, p.added, p.userid, p.topicid,
                    t.subject, t.forumid,
                    f.name, f.minclassread, f.guest_read
             FROM forum_posts p
             JOIN forum_topics t ON t.id = p.topicid
             JOIN forum_forums f ON f.id = t.forumid
             WHERE t.subject LIKE ? OR p.body LIKE ?
             ORDER BY p.added DESC
             $limit",
            [$like, $like]
        )->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Search only in topic subject
        $count = (int) DB::run(
            'SELECT COUNT(DISTINCT t.id)
             FROM forum_topics t
             JOIN forum_forums f ON f.id = t.forumid
             WHERE t.subject LIKE ?',
            [$like]
        )->fetchColumn();

        [$pager, $limit] = pagination(
            30,
            $count,
            url('forum/search') . '?keywords=' . rawurlencode($keywords) . '&'
        );

        $results = DB::run(
            "SELECT t.id AS topicid, t.subject, t.forumid,
                    p.added, p.userid,
                    f.name, f.minclassread, f.guest_read
             FROM forum_topics t
             JOIN forum_posts p ON p.topicid = t.id
             JOIN forum_forums f ON f.id = t.forumid
             WHERE t.subject LIKE ?
             GROUP BY t.id
             ORDER BY p.added DESC
             $limit",
            [$like]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($results === []) {
        redirect('forum/search', __('Nothing Found'), 'info');
    }
}

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Search'));
block_begin(__('Search'));
render_flash();
ForumsHelper::forumheader('search');
?>

<!-- === Search form === -->
<div class="border-box p-2">
    <form method="get" action="<?= e(url('forum/search')) ?>">
        <div class="text-center">
            <input
                type="text"
                class="form-control"
                style="max-width:360px;margin:0 auto 12px;"
                name="keywords"
                minlength="3"
                maxlength="40"
                value="<?= e($keywords) ?>"
            >
        </div>
        <div class="text-center">
            <button type="submit" class="ttbtn"><?= e(__('Search Topic')) ?></button>
            <button type="submit" class="ttbtn" name="type" value="deep">
                <?= e(__('Search Post')) ?>
            </button>
        </div>
    </form>
</div>
<!-- === /Search form === -->

<?php if ($keywords !== '') : ?>
    <!-- === Search results === -->
    <div class="table-responsive p-3">
        <p class="text-center">
            <?= e(__('Search')) ?>: <b><?= e($keywords) ?></b>
        </p>

        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Subject')) ?></th>
                    <th><?= e(__('Forum')) ?></th>
                    <th><?= e(__('Added')) ?></th>
                    <th><?= e(__('Added By')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($results as $row) :
                // Skip forums the user is not allowed to read
                if (
                    (int) ($row['minclassread'] ?? 0) > (int) ($currentUser->class ?? 0)
                    && ($row['guest_read'] ?? '') === 'no'
                ) {
                    continue;
                }
                ?>
                <tr>
                    <td>
                        <a href="<?= e(url('post/view/' . (int) $row['topicid'])) ?>">
                            <?= e($row['subject'] ?? '') ?>
                        </a>
                    </td>
                    <td>
                        <a href="<?= e(url('topic/view/' . (int) $row['forumid'])) ?>">
                            <?= e($row['name'] ?? '') ?>
                        </a>
                    </td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?></td>
                    <td><?= coloredname((int) ($row['userid'] ?? 0)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <!-- === /Search results === -->

    <?= $pager ?>
<?php endif; ?>

<?php
block_end();
theme_footer();