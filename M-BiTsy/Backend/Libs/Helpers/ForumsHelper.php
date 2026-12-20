<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\Auth;
use Backend\Libs\DB;
use PDO;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Forum access, admin category/forum lists, reorder, and small UI blocks.
 */
class ForumsHelper
{
    // =========================================================================
    // 1. Access guard
    // =========================================================================

    /**
     * Ensure forums are enabled and the visitor may access them.
     * Redirects on failure; returns the current user object on success.
     */
    public static function forum_guard(): object
    {
        $user = Auth::user();

        if (empty(CONFIG['FORUMS'])) {
            redirect('home', __('Forums closed'), 'info');
        }

        if (empty(CONFIG['FORUMS_GUESTREAD']) && !Auth::check()) {
            redirect('authorise/login', __('No forum guest allowed'), 'info');
        }

        if (
            $user->forumbanned === 'yes'
            || $user->view_forum === 'no'
        ) {
            redirect('home', __('No permission to view forums'), 'info');
        }

        return $user;
    }

    // =========================================================================
    // 2. Admin data
    // =========================================================================

    /**
     * All forum categories ordered for admin / index.
     *
     * @return list<array<string, mixed>>
     */
    public static function getCats(): array
    {
        return DB::run(
            'SELECT id, name, sort FROM forumcats ORDER BY sort, name'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Admin data for forums.
     *
     * @param int $id  Category id. 0 = all categories / all forums (admin list).
     *
     * @return array{
     *   forumcat: list<array<string, mixed>>,
     *   forumforum: list<array<string, mixed>>,
     *   query: list<array<string, mixed>>,
     *   name: string,
     *   groups: list<array<string, mixed>>
     * }
     */
    public static function getForums(int $id = 0): array
    {
        // Categories (always all – needed for dropdowns)
        $forumcat = DB::run(
            'SELECT * FROM forumcats ORDER BY sort, name'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Forums
        if ($id > 0) {
            $forumforum = DB::run(
                'SELECT * FROM forum_forums WHERE category = ? ORDER BY sort, name',
                [$id]
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $name = (string) DB::run(
                'SELECT name FROM forumcats WHERE id = ? LIMIT 1',
                [$id]
            )->fetchColumn();
        } else {
            // Admin overview – all forums
            $forumforum = DB::run(
                'SELECT * FROM forum_forums ORDER BY category ASC, sort ASC, name ASC'
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $name = '';
        }

        $groups = DB::run(
            'SELECT * FROM `groups` ORDER BY group_id ASC'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'forumcat'   => $forumcat,
            'forumforum' => $forumforum,
            'query'      => $forumforum, // alias for older templates
            'name'       => $name,
            'groups'     => $groups,
        ];
    }
    
    // =========================================================================
    // 3. Reorder
    // =========================================================================

    /**
     * Move a category up/down by swapping sort values.
     * Always redirects (never returns).
     */
    public static function reorder(int $id, string $move): never
    {
        if ($id < 1 || !in_array($move, ['up', 'down'], true)) {
            redirect('forumcat/admin', __('Invalid forumcat'), 'info');
        }

        $row = DB::run(
            'SELECT sort FROM forumcats WHERE id = ? LIMIT 1',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            redirect('forumcat/admin', __('No forum cat found'), 'info');
        }

        $current = (int) $row['sort'];
        $swap    = $move === 'up' ? $current - 1 : $current + 1;

        // Swap with the neighbour that currently holds $swap.
        DB::run(
            'UPDATE forumcats SET sort = ? WHERE sort = ?',
            [$current, $swap]
        );
        DB::run(
            'UPDATE forumcats SET sort = ? WHERE id = ?',
            [$swap, $id]
        );

        redirect('forumcat/admin', __('Moved'), 'success');
    }

    /**
     * Move a forum within its category up/down.
     * Always redirects (never returns).
     */
    public static function reorderForum(int $catId, int $forumId, string $move): never
    {
        if ($catId < 1 || $forumId < 1 || !in_array($move, ['up', 'down'], true)) {
            redirect('forumcat/admin', __('Invalid forum'), 'info');
        }

        $current = (int) DB::run(
            'SELECT sort FROM forum_forums WHERE id = ? AND category = ? LIMIT 1',
            [$forumId, $catId]
        )->fetchColumn();

        $exists = DB::run(
            'SELECT 1 FROM forum_forums WHERE id = ? AND category = ? LIMIT 1',
            [$forumId, $catId]
        )->fetchColumn();

        if (!$exists) {
            redirect('forumcat/admin', __('No forum id found'), 'info');
        }

        $swap = $move === 'up' ? $current - 1 : $current + 1;

        DB::run(
            'UPDATE forum_forums SET sort = ?
             WHERE sort = ? AND category = ? AND id != ?',
            [$current, $swap, $catId, $forumId]
        );
        DB::run(
            'UPDATE forum_forums SET sort = ? WHERE id = ?',
            [$swap, $forumId]
        );

        redirect('forumcat/admin', __('Moved'), 'success');
    }

    // =========================================================================
    // 4. UI blocks
    // =========================================================================

    /**
     * Home/sidebar block: latest topics the visitor may read.
     * Prints HTML directly.
     */
    public static function latestforumposts(int $sub_id = 0): void
    {
        unset($sub_id); // Reserved for future filtered views.

        $user  = Auth::user();
        $class = (int) ($user->class ?? 0);
?>
        <div class="table-responsive tt_block">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th><?= e(__('Latest Topic')) ?></th>
                        <th><?= e(__('Replies')) ?></th>
                        <th><?= e(__('Views')) ?></th>
                        <th><?= e(__('Author')) ?></th>
                        <th><?= e(__('Last Post')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $topics = DB::run(
                        'SELECT id, subject, forumid, userid, views, lastpost
                     FROM forum_topics
                     ORDER BY lastpost DESC
                     LIMIT 8'
                    )->fetchAll(PDO::FETCH_ASSOC);

                    if ($topics === []) {
                        echo '<tr><td colspan="5">' . e(__('No Latest Topics')) . '</td></tr>';
                    }

                    foreach ($topics as $topic) {
                        $forum = DB::run(
                            'SELECT name, minclassread, guest_read
                         FROM forum_forums
                         WHERE id = ?
                         LIMIT 1',
                            [(int) $topic['forumid']]
                        )->fetch(PDO::FETCH_ASSOC);

                        if (!$forum) {
                            continue;
                        }

                        // Honour minclassread / guest_read.
                        $minClass  = (int) ($forum['minclassread'] ?? 0);
                        $guestRead = (($forum['guest_read'] ?? '') === 'yes');
                        $canRead   = ($class >= $minClass) || $guestRead;

                        if (!$canRead) {
                            continue;
                        }

                        $posts   = (int) DB::run(
                            'SELECT COUNT(id) FROM forum_posts WHERE topicid = ?',
                            [(int) $topic['id']]
                        )->fetchColumn();
                        $replies = max(0, $posts - 1);

                        $last = DB::run(
                            'SELECT added, userid
                         FROM forum_posts
                         WHERE topicid = ?
                         ORDER BY id DESC
                         LIMIT 1',
                            [(int) $topic['id']]
                        )->fetch(PDO::FETCH_ASSOC) ?: [];
                    ?>
                        <tr>
                            <td>
                                <b>
                                    <a href="<?= e(url('post/view/' . (int) $topic['id'] . '/last/#last')) ?>">
                                        <?= e((string) ($topic['subject'] ?? '')) ?>
                                    </a>
                                </b>
                            </td>
                            <td><?= $replies ?></td>
                            <td><?= (int) ($topic['views'] ?? 0) ?></td>
                            <td class="text-center"><?= coloredname((int) ($topic['userid'] ?? 0)) ?></td>
                            <td>
                                <small>
                                    by <b><?= coloredname((int) ($last['userid'] ?? 0)) ?></b><br>
                                    <?= e(date('j F y', strtotime(user_timezone_date($last['added'])))) ?>
                                </small>
                            </td>
                        </tr>
                    <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>
<?php
    }

    /**
     * Forum top bar: search, new posts, mark read, breadcrumb.
     *
     * $location may contain trusted pre-built HTML (e.g. linked forum name).
     * Callers must escape untrusted parts before passing them in.
     */
    public static function forumheader(string $location = ''): void
    {
        echo "<div class='rounded p-2'>";
        echo '<b>' . e(__('Controls')) . '</b> &middot; ';
        echo "<i class='fa fa-search' aria-hidden='true'></i>&nbsp;";
        echo "<a href='" . e(url('forum/search')) . "'>" . e(__('Search')) . '</a>&nbsp;';
        echo "<a href='" . e(url('forum/unread')) . "'>" . e(__('New posts')) . '</a> &middot; ';
        echo "<a href='" . e(url('forum/markread')) . "'>" . e(__('Mark unread')) . '</a>';
        echo '</div><br>';

        echo "<div class='rounded p-1'>"
            . e(__('You are in')) . ': '
            . "<a href='" . e(url('forum/view')) . "'>" . e(__('Forum')) . '</a>'
            . ' / <b>' . $location . '</b>'
            . '</div><br>';
    }
}
