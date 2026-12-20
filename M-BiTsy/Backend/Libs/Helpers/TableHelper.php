<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\Auth;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Shared HTML tables used across the site.
 *
 * - commentTable()  news / torrent / request comments
 * - torrentTable()  browse / search / home torrent rows
 * - waitHours()     optional low-ratio wait before download is allowed
 *
 * Column set for torrentTable comes from CONFIG['TORRENTTABLE_COLUMNS']
 * e.g. "category,name,dl,size,seeders,leechers"
 */
final class TableHelper
{
    // =========================================================================
    // 1. Comment list
    // =========================================================================

    /**
     * Render a list of comments (torrent / news / req).
     *
     * Expected row keys (from JOIN users):
     *   id, user, text, added, avatar, title, signature,
     *   uploaded, downloaded, privacy
     *
     * @param iterable<array<string, mixed>> $rows
     * @param int    $parentId  Parent torrent/news/req id (for edit/delete URLs)
     * @param string $type      torrent | news | req | …
     */
    public static function commentTable(iterable $rows, int $parentId, string $type = ''): void
    {
        $user = Auth::user();
        $uid  = (int) ($user->id ?? 0);

        $defaultAvatar = url('storage/theme/default/images/misc/default_avatar.webp');

        foreach ($rows as $row) {
            $posterId = (int) ($row['user'] ?? 0);
            $isSystem = $posterId < 1;

            $privacy    = (string) ($row['privacy'] ?? '');
            $avatarFile = (string) ($row['avatar'] ?? '');

            // Poster avatar (not the current viewer).
            if ($avatarFile === '') {
                $avatar = $defaultAvatar;
            } else {
                $avatar = data_uri(AVATAR_PATH . '/' . basename($avatarFile)) ?? $defaultAvatar;
            }

            // Strong privacy hides stats unless the viewer can edit users.
            $hideStats = $isSystem
                || ($privacy === 'strong' && $user->edit_users !== 'yes');

            $uploaded   = $hideStats ? '---' : mksize($row['uploaded'] ?? 0);
            $downloaded = $hideStats ? '---' : mksize($row['downloaded'] ?? 0);
            $ratio      = $hideStats
                ? '---'
                : (((float) ($row['downloaded'] ?? 0) > 0)
                    ? number_format((float) ($row['uploaded'] ?? 0) / (float) $row['downloaded'], 2)
                    : '---');

            $title     = $isSystem ? '' : format_comment((string) ($row['title'] ?? ''));
            $signature = $isSystem ? '' : format_comment((string) ($row['signature'] ?? ''));
            $text      = format_comment((string) ($row['text'] ?? ''));

            // Edit: staff with matching permission, or the comment author.
            $canEdit =
                ($type === 'torrent' && $user->edit_torrents === 'yes')
                || ($type === 'news' && $user->edit_news === 'yes')
                || ($type === 'req')
                || ($uid > 0 && $uid === $posterId);

            // Delete: staff only (by type permission).
            $canDelete =
                ($type === 'torrent' && $user->delete_torrents === 'yes')
                || ($type === 'news' && $user->delete_news === 'yes')
                || $type === 'req';

            $commentId = (int) ($row['id'] ?? 0);
            ?>
            <div class="comment-item border-box">
                <div class="comment-header">
                    <b><?= $isSystem ? e(__('System')) : coloredname($posterId) ?></b>
                    <span>
                        <?= e(__('Posted')) ?>:
                        <?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?>
                    </span>
                </div>

                <div class="comment-side">
                    <?php if ($hideStats && !$isSystem) : ?>
                        <a href="<?= e(url('profile/view/' . $posterId)) ?>"><b><?= e(__('Private')) ?></b></a><br>
                        <img width="80" height="80" src="<?= e($defaultAvatar) ?>" alt="">
                    <?php else : ?>
                        <a href="<?= e(url('profile/view/' . $posterId)) ?>">
                            <b><?= $isSystem ? e(__('System')) : coloredname($posterId) ?></b>
                        </a><br>
                        <?= $title ?><br>
                        <img width="80" height="80" src="<?= e($avatar) ?>" alt=""><br>
                        <i class="fa fa-upload" aria-hidden="true"></i> <?= e((string) $uploaded) ?><br>
                        <i class="fa fa-download" aria-hidden="true"></i> <?= e((string) $downloaded) ?><br>
                        <?= e(__('Ratio')) ?>: <?= get_ratio_color($ratio) ?>
                    <?php endif; ?>
                </div>

                <div class="comment-body">
                    <a id="comment<?= $commentId ?>"></a>
                    <div class="p-2"><?= $text ?></div>
                    <?php if ($signature !== '') : ?>
                        <hr><?= $signature ?>
                    <?php endif; ?>
                </div>

                <div class="comment-actions">
                    <?php if ($canEdit) : ?>
                        <a href="#" onclick="document.getElementById('editModal<?= $commentId ?>').classList.add('open'); return false;">
                            <i class="fa fa-pencil" title="<?= e(__('Edit')) ?>"></i>
                        </a>
                    <?php endif; ?>

                    <?php if ($canDelete) : ?>
                        <a href="<?= e(url("comment/delete/{$commentId}/{$parentId}/{$type}")) ?>">
                            <i class="fa fa-trash" title="<?= e(__('Delete')) ?>"></i>
                        </a>
                    <?php endif; ?>

                    <a href="#" onclick="document.getElementById('reportModal').classList.add('open'); return false;">
                        <i class="fa fa-flag" title="<?= e(__('Report')) ?>"></i>
                    </a>
                </div>
            </div>


        <!-- Report Modal -->
<form method="post" action="<?= e(url('report/submit')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="reportModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <p class="text-center"><?= e(__('Are you sure you want to report this comment?')) ?></p>

                    <input type="hidden" name="id" value="<?= e((string) ($row['id'] ?? '')) ?>">
                    <input type="hidden" name="type" value="<?= e((string) ($type ?? '')) ?>">

                    <p class="text-center"><?= e(__('Reason')) ?></p>
                    <input
                        class="form-control fullwidth"
                        type="text"
                        name="reason"
                        placeholder="<?= e(__('Enter reason')) ?>"
                        required
                    >
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('reportModal').classList.remove('open');">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>

            <?php if ($canEdit) : ?>
                <form method="post" action="<?= e(url('comment/submit/' . $parentId . '/' . $type)) ?>">
                    <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                    <div class="modal" id="editModal<?= $commentId ?>">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-body">
                                    <input type="hidden" name="comment_id" value="<?= $commentId ?>">
                                    <?php textbbcode('submit', 'text', (string) ($row['text'] ?? '')); ?>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="ttbtn" onclick="document.getElementById('editModal<?= $commentId ?>').classList.remove('open')">
                                        <?= e(__('Close')) ?>
                                    </button>
                                    <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif;
        }
    }

    // =========================================================================
    // 2. Torrent list table
    // =========================================================================

    /**
     * Main torrent list table (browse / search / user uploads / home).
     *
     * Columns are driven by CONFIG['TORRENTTABLE_COLUMNS'] (comma list).
     * Supported keys: category, name, dl, magnet, uploader, tube, tmdb,
     * comments, nfo, size, completed, seeders, leechers, health, external,
     * added, wait, rating, admin.
     *
     * @param iterable<array<string, mixed>> $rows
     * @param string $columns  Comma list; empty = CONFIG default
     */
    public static function torrentTable(iterable $rows, string $columns = ''): void
    {
        if ($columns === '') {
            $columns = (string) (CONFIG['TORRENTTABLE_COLUMNS']
                ?? 'category,name,dl,size,seeders,leechers');
        }

        $user = Auth::user();
        $wait = self::waitHours($user);
        $cols = array_values(array_filter(array_map(
            static fn (string $c): string => strtolower(trim($c)),
            explode(',', $columns)
        )));

        // ---- Header ----
        echo '<div class="table-responsive"><table class="table tt-torrent-table"><thead><tr>';

        foreach ($cols as $col) {
            echo match ($col) {
                'category'  => '<th class="tt-col-icon">' . e(__('Type')) . '</th>',
                'name'      => '<th class="tt-col-name">' . e(__('Name')) . '</th>',
                'dl'        => '<th class="tt-col-icon">' . e(__('Download')) . '</th>',
                'magnet'    => '<th class="tt-col-icon">' . e(__('Magnet')) . '</th>',
                'uploader'  => '<th>' . e(__('Uploader')) . '</th>',
                'tube'      => '<th class="tt-col-icon">' . e(__('Youtube')) . '</th>',
                'tmdb'      => '<th class="tt-col-icon">Api</th>',
                'comments'  => '<th class="tt-col-num">' . e(__('Comm')) . '</th>',
                'nfo'       => '<th class="tt-col-icon">' . e(__('Nfo')) . '</th>',
                'size'      => '<th class="tt-col-num">' . e(__('Size')) . '</th>',
                'completed' => '<th class="tt-col-num">C</th>',
                'seeders'   => '<th class="tt-col-num">S</th>',
                'leechers'  => '<th class="tt-col-num">L</th>',
                'health'    => '<th class="tt-col-icon">' . e(__('Health')) . '</th>',
                'external'  => !empty(CONFIG['ALLOWEXTERNAL'])
                    ? '<th class="tt-col-num">' . e(__('L/E')) . '</th>' : '',
                'added'     => '<th class="tt-col-num">' . e(__('Added')) . '</th>',
                'wait'      => $wait > 0 ? '<th class="tt-col-num">' . e(__('Wait')) . '</th>' : '',
                'rating'    => '<th class="tt-col-icon">' . e(__('Rating')) . '</th>',
                'admin'     => ((int) ($user->class ?? 0) >= 7)
                    ? '<th class="tt-col-icon">' . e(__('Staff')) . '</th>' : '',
                default     => '',
            };
        }

        echo '</tr></thead><tbody>';

        // ---- Rows ----
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            echo '<tr>';

            foreach ($cols as $col) {
                switch ($col) {
                    case 'category':
                        echo '<td class="tt-col-icon">';
                        if (!empty($row['cat_name'])) {
                            echo '<a href="' . e(url('torrents/browse?cat=' . (int) ($row['category'] ?? 0))) . '">';
                            if (!empty($row['cat_pic'])) {
                                echo '<i class="fa ' . e((string) $row['cat_pic']) . '" title="' . e((string) $row['cat_name']) . '"></i>';
                            } else {
                                echo e(CutName(($row['cat_parent'] ?? '') . ': ' . $row['cat_name'], 12));
                            }
                            echo '</a>';
                        } else {
                            echo '–';
                        }
                        echo '</td>';
                        break;

                    case 'name':
                        $name  = e(CutName((string) ($row['name'] ?? ''), 48));
                        $flags = '';
                        $addedTs = strtotime((string) ($row['added'] ?? ''));
                        if ($addedTs !== false && $addedTs >= strtotime('yesterday')) {
                            $flags .= ' <span class="text-danger"><b>(' . e(__('New')) . ')</b></span>';
                        }
                        if ((int) ($row['freeleech'] ?? 0) === 1) {
                            $flags .= " <i class='fa fa-sun-o' title='" . e(__('Freeleech')) . "'></i>";
                        }
                        if (($row['vip'] ?? '') === 'yes') {
                            $flags .= " <i class='fa fa-user-secret' title='" . e(__('VIP')) . "'></i>";
                        }
                        if (($row['sticky'] ?? '') === 'yes') {
                            $flags .= " <i class='fa fa-thumb-tack' title='" . e(__('Sticky')) . "'></i>";
                        }
                        echo '<td class="tt-col-name"><a href="' . e(url("torrent/view/{$id}/hit")) . '">'
                           . $name . '</a>' . $flags . '</td>';
                        break;

                    case 'dl':
                        echo '<td class="tt-col-icon"><a href="' . e(url("torrents/download/{$id}"))
                           . '"><i class="fa fa-download text-success"></i></a></td>';
                        break;

                    case 'magnet':
                        // External torrents get a magnet; local show a home icon.
                        if (($row['external'] ?? '') === 'yes' && !empty($row['info_hash'])) {
                            $href = 'magnet:?xt=urn:btih:' . rawurlencode((string) $row['info_hash'])
                                  . '&dn=' . rawurlencode((string) ($row['name'] ?? ''));
                            echo '<td class="tt-col-icon"><a href="' . e($href)
                               . '"><i class="fa fa-magnet text-success"></i></a></td>';
                        } else {
                            echo '<td class="tt-col-icon"><i class="fa fa-home text-success" title="'
                               . e(__('Local')) . '"></i></td>';
                        }
                        break;

                    case 'uploader':
                        $isAnon  = (($row['anon'] ?? '') === 'yes' || ($row['privacy'] ?? '') === 'strong');
                        $isOwn   = (int) ($user->id ?? 0) === (int) ($row['owner'] ?? 0);
                        $isStaff = ($user->edit_torrents ?? '') === 'yes';
                        echo '<td>';
                        if ($isAnon && !$isOwn && !$isStaff) {
                            echo e(__('anon'));
                        } elseif (!empty($row['owner'])) {
                            echo '<a href="' . e(url('profile/view/' . (int) $row['owner'])) . '">'
                               . coloredname((int) $row['owner']) . '</a>';
                        } else {
                            echo e(__('unknown'));
                        }
                        echo '</td>';
                        break;

                    case 'tube':
                        echo !empty($row['tube'])
                            ? '<td class="tt-col-icon"><a href="' . e((string) $row['tube'])
                              . '" target="_blank" rel="noopener"><i class="fa fa-youtube-play text-danger"></i></a></td>'
                            : '<td class="tt-col-icon">–</td>';
                        break;

                    case 'tmdb':
                        echo !empty($row['tmdb'])
                            ? '<td class="tt-col-icon"><a href="' . e((string) $row['tmdb']) . '" target="_blank" rel="noopener">TMDB</a></td>'
                            : '<td class="tt-col-icon">–</td>';
                        break;

                    case 'comments':
                        echo '<td class="tt-col-num"><a href="' . e(url("comment/view/{$id}/torrent")) . '"><b>'
                           . (int) ($row['comments'] ?? 0) . '</b></a></td>';
                        break;

                    case 'nfo':
                        echo (($row['nfo'] ?? '') === 'yes')
                            ? '<td class="tt-col-icon"><i class="fa fa-file-text-o" title="' . e(__('NFO')) . '"></i></td>'
                            : '<td class="tt-col-icon">–</td>';
                        break;

                    case 'size':
                        echo '<td class="tt-col-num">' . e(mksize($row['size'] ?? 0)) . '</td>';
                        break;

                    case 'completed':
                        echo '<td class="tt-col-num" style="color:#f59e0b"><b>'
                           . number_format((int) ($row['times_completed'] ?? 0)) . '</b></td>';
                        break;

                    case 'seeders':
                        echo '<td class="tt-col-num text-success"><b>'
                           . number_format((int) ($row['seeders'] ?? 0)) . '</b></td>';
                        break;

                    case 'leechers':
                        echo '<td class="tt-col-num text-danger"><b>'
                           . number_format((int) ($row['leechers'] ?? 0)) . '</b></td>';
                        break;

                    case 'health':
                        $h = health((int) ($row['leechers'] ?? 0), (int) ($row['seeders'] ?? 0));
                        echo '<td class="tt-col-icon"><img src="'
                           . e(url("storage/theme/default/images/health/health_{$h}.webp"))
                           . '" alt="" width="16" height="16"></td>';
                        break;

                    case 'external':
                        if (!empty(CONFIG['ALLOWEXTERNAL'])) {
                            echo '<td class="tt-col-num">'
                               . e((($row['external'] ?? '') === 'yes') ? __('E') : __('L'))
                               . '</td>';
                        }
                        break;

                    case 'added':
                        echo '<td class="tt-col-num">'
                           . e(date('j M y', strtotime($row['added'] ?? '')))
                           . '</td>';
                        break;

                    case 'wait':
                        // Show remaining hours until a low-ratio member may download.
                        if ($wait > 0) {
                            $addedTs = strtotime((string) ($row['added'] ?? 'now')) ?: time();
                            $elapsed = (int) floor((time() - $addedTs) / 3600);
                            if ($elapsed < $wait && ($row['external'] ?? '') !== 'yes') {
                                echo '<td class="tt-col-num">' . ($wait - $elapsed) . 'h</td>';
                            } else {
                                echo '<td class="tt-col-num">–</td>';
                            }
                        }
                        break;

                    case 'rating':
                        $average = (int) ceil((float) ($row['rating'] ?? 0));
                        echo $average > 0
                            ? '<td class="tt-col-icon"><img src="'
                              . e(url("storage/theme/default/images/rating/{$average}.webp"))
                              . '" alt="" height="14"></td>'
                            : '<td class="tt-col-icon">–</td>';
                        break;

                    case 'admin':
                        if ((int) (Auth::isStaff() OR $_GET['url'] == 'bookmark/view')) {
                            echo '<td class="tt-col-icon"><input type="checkbox" name="ids[]" value="' . $id . '"></td>';
                        }
                        break;
                }
            }

            echo '</tr>';
        }

        echo '</tbody></table></div>';
    }

    // =========================================================================
    // 3. Wait period for low-ratio members
    // =========================================================================

    /**
     * Hours a low-ratio / low-upload member must wait after a torrent is added
     * before downloading (local torrents only). Returns 0 if wait is off.
     *
     * Thresholds come from CONFIG ratio/gig bands (RATIOA–D, GIGSA–D, A–D_WAIT).
     */
    private static function waitHours(?object $user): int
    {
        if (
            empty(CONFIG['MEMBERSONLY_WAIT'])
            || empty(CONFIG['MEMBERSONLY'])
            || $user === null
        ) {
            return 0;
        }

        // Only certain classes are subject to the wait.
        $classWait = explode(',', (string) (CONFIG['CLASS_WAIT'] ?? '1'));

        if (!in_array((string) ($user->class ?? ''), $classWait, true)) {
            return 0;
        }

        $gigs  = ((float) ($user->uploaded ?? 0)) / (1024 ** 3);
        $ratio = ((float) ($user->downloaded ?? 0) > 0)
            ? ((float) $user->uploaded / (float) $user->downloaded)
            : 999.0;

        // Lowest band first — first match wins.
        if ($ratio < (float) (CONFIG['RATIOA'] ?? 0) || $gigs < (float) (CONFIG['GIGSA'] ?? 0)) {
            return (int) (CONFIG['A_WAIT'] ?? 0);
        }
        if ($ratio < (float) (CONFIG['RATIOB'] ?? 0) || $gigs < (float) (CONFIG['GIGSB'] ?? 0)) {
            return (int) (CONFIG['B_WAIT'] ?? 0);
        }
        if ($ratio < (float) (CONFIG['RATIOC'] ?? 0) || $gigs < (float) (CONFIG['GIGSC'] ?? 0)) {
            return (int) (CONFIG['C_WAIT'] ?? 0);
        }
        if ($ratio < (float) (CONFIG['RATIOD'] ?? 0) || $gigs < (float) (CONFIG['GIGSD'] ?? 0)) {
            return (int) (CONFIG['D_WAIT'] ?? 0);
        }

        return 0;
    }
}