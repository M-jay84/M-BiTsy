<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Site homepage.
 *
 * Sections (when enabled / permitted):
 *  - Hit & Run notice
 *  - News
 *  - Shoutbox
 *  - Latest forum posts
 *  - Forums index
 *  - Torrent carousel / grid / table
 *  - Recently visited users
 *  - Disclaimer
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\ForumsHelper;
use Backend\Libs\Helpers\TableHelper;

$currentUser = Auth::user();
$userId      = (int) ($currentUser->id ?? 0);

theme_header(CONFIG['SITENAME'] ?? 'Home');
render_flash();

// ------------------------------------------------------------------
// Hit & Run notice
// ------------------------------------------------------------------
if (!empty(CONFIG['HNR_ENABLED']) && Auth::check()) {
    $userId = (int) Auth::id();

    $hnrCount = (int) DB::run(
        "SELECT COUNT(*) FROM snatched
         WHERE uid = ? AND hnr = 'yes' AND done = 'no'",
        [$userId]
    )->fetchColumn();

    if ($hnrCount > 0) {
        block_begin(__('Hit & Run'));
        echo '<div class="text-center p-2">';
        echo sprintf(
            __('Hit & Run Notice'),          // e.g. "%s has %d Hit & Run(s). <a href=\"...\">Trade them</a>"
            coloredname($userId),
            $hnrCount
        );
        // Optional direct link
        echo ' &mdash; <a href="' . e(url('snatch/trade')) . '">' . e(__('Trade')) . '</a>';
        echo '</div>';
        block_end();
    }
}

// ------------------------------------------------------------------
// News
// ------------------------------------------------------------------
if (!empty(CONFIG['NEWSON'])) {
    block_begin(__('News'));

    $news = DB::run(
        'SELECT n.id, n.title, n.added, n.body, u.id AS userid
         FROM news n
         LEFT JOIN users u ON u.id = n.userid
         ORDER BY n.added DESC
         LIMIT 8'
    )->fetchAll(PDO::FETCH_ASSOC);

    if ($news === []) {
        echo '<p class="text-center text-muted">' . e(__('No News')) . '</p>';
    } else {
        foreach ($news as $i => $item) {
            $numComm = (int) DB::run(
                'SELECT COUNT(*) FROM comments WHERE news = ?',
                [(int) $item['id']]
            )->fetchColumn();
            ?>
            <!-- === News item === -->
            <div class="mb-3 p-2" style="border-bottom:1px solid #2a2a2a;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <b><?= e($item['title']) ?></b>
                        <span class="small text-muted">
                            — <?= e(date('j F y', strtotime(user_timezone_date($item['added'])))) ?>
                            by <?= $item['userid']
                                ? coloredname((int) $item['userid'])
                                : e(__('Unknown User')) ?>
                        </span>
                    </div>
                    <a href="#"
                       onclick="document.getElementById('news<?= (int) $item['id'] ?>').classList.toggle('open'); return false;"
                       class="small">
                        <i class="fa fa-plus"></i>
                    </a>
                </div>

                <div class="collapse <?= $i < 2 ? 'open' : '' ?>" id="news<?= (int) $item['id'] ?>">
                    <div class="mt-2">
                        <?= format_comment($item['body'] ?? '') ?>
                    </div>
                </div>

                <div class="small mt-1">
                    <?= e(__('Comments')) ?>:
                    <a href="<?= e(url('comment/view/' . (int) $item['id'] . '/news')) ?>">
                        <?= number_format($numComm) ?>
                    </a>
                </div>
            </div>
            <!-- === /News item === -->
            <?php
        }
    }

    block_end();
}

// ------------------------------------------------------------------
// Shoutbox
// ------------------------------------------------------------------
if (!empty(CONFIG['SHOUTBOX']) && ($currentUser->hideshoutbox ?? '') !== 'yes') {
    block_begin(__('Shoutbox'));
    echo '<div id="shoutbox"></div>';

    if (Auth::check()) {
        ?>
        <!-- === Shoutbox form === -->
        <form id="contactForm1" name="contactForm1"
              action="<?= e(url('shoutbox/add')) ?>" method="post" class="mt-2">
            <?= csrf_field() ?>
            <?php shoutbbcode('contactForm1', 'message'); ?>
        </form>
        <!-- === /Shoutbox form === -->
        <?php
    }

    block_end();
}

// ------------------------------------------------------------------
// Latest forum posts
// ------------------------------------------------------------------
if (!empty(CONFIG['LATESTFORUMPOSTONINDEX'])) {
    block_begin(__('Latest Post'));
    ForumsHelper::latestforumposts();
    block_end();
}

// ------------------------------------------------------------------
// Forums on index
// ------------------------------------------------------------------
if (!empty(CONFIG['FORUMONINDEX'])) {
    block_begin(__('Forum'));

    $cats = DB::run(
        'SELECT * FROM forumcats ORDER BY sort ASC, name ASC'
    )->fetchAll(PDO::FETCH_ASSOC);

    if ($cats === []) {
        echo '<p class="text-center text-muted">' . e(__('No Forums Found')) . '</p>';
    } else {
        foreach ($cats as $cat) {
            $forums = DB::run(
                'SELECT * FROM forum_forums WHERE category = ? ORDER BY sort ASC, name ASC',
                [(int) $cat['id']]
            )->fetchAll(PDO::FETCH_ASSOC);

            if ($forums === []) {
                continue;
            }
            ?>
            <!-- === Forum category: <?= e($cat['name']) ?> === -->
            <div class="table-responsive mb-3">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th><?= e($cat['name']) ?></th>
                            <th style="width:90px"><?= e(__('Topics')) ?></th>
                            <th style="width:90px"><?= e(__('Posts')) ?></th>
                            <th style="width:180px"><?= e(__('Last Post')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($forums as $f) :
                        $topicCount = (int) DB::run(
                            'SELECT COUNT(*) FROM forum_topics WHERE forumid = ?',
                            [(int) $f['id']]
                        )->fetchColumn();

                        $postCount = (int) DB::run(
                            'SELECT COUNT(*) FROM forum_posts
                             WHERE topicid IN (SELECT id FROM forum_topics WHERE forumid = ?)',
                            [(int) $f['id']]
                        )->fetchColumn();

                        $last = DB::run(
                            'SELECT p.userid, p.added, t.subject, t.id AS topicid
                             FROM forum_posts p
                             JOIN forum_topics t ON t.id = p.topicid
                             WHERE t.forumid = ?
                             ORDER BY p.id DESC
                             LIMIT 1',
                            [(int) $f['id']]
                        )->fetch(PDO::FETCH_ASSOC);
                        ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('topic/view/' . (int) $f['id'])) ?>">
                                    <b><?= e($f['name']) ?></b>
                                </a>
                                <?php if (!empty($f['description'])) : ?>
                                    <br>
                                    <small class="text-muted"><?= e($f['description']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= $topicCount ?></td>
                            <td><?= $postCount ?></td>
                            <td class="small">
                                <?php if ($last) : ?>
                                    <a href="<?= e(url('post/view/' . (int) $last['topicid'] . '/last/#last')) ?>">
                                        <?= e(CutName($last['subject'] ?? '', 20)) ?>
                                    </a><br>
                                    <?= coloredname((int) $last['userid']) ?><br>
                                    <span class="text-muted">
                                        <?= e(date('j F y', strtotime(user_timezone_date($last['added'] ?? '')))) ?>
                                    </span>
                                <?php else : ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <!-- === /Forum category === -->
            <?php
        }
    }

    block_end();
}

// ------------------------------------------------------------------
// Torrents (carousel / grid / table)
// ------------------------------------------------------------------
$canViewTorrents = ($currentUser->view_torrents ?? '') === 'yes';

$torrents = [];

if ($canViewTorrents) {
    $torrents = DB::run(
        "SELECT t.id, t.name, t.seeders, t.leechers, t.image1, t.sticky, t.added
         FROM torrents t
         WHERE t.visible = 'yes' AND t.banned = 'no'
         ORDER BY t.sticky DESC, t.added DESC
         LIMIT 24"
    )->fetchAll(PDO::FETCH_ASSOC);
}

if ($canViewTorrents && $torrents !== []) :
    // Carousel
    block_begin(__('Carousel'));
    ?>
    <!-- === Torrent carousel === -->
    <div class="poster-carousel" id="posterCarousel">
        <button class="carousel-btn prev" type="button">‹</button>

        <div class="carousel-track-wrapper">
            <div class="carousel-track">
                <?php foreach (array_slice($torrents, 0, 15) as $row) : ?>
                    <div class="carousel-slide">
                        <a href="<?= e(url('torrent/view/' . (int) $row['id'])) ?>">
                            <img src="<?= e(data_uri(IMAGE_PATH . '/' . $row['image1'])) ?>"
                                 alt="<?= e($row['name'] ?? '') ?>"
                                 title="<?= e($row['name'] ?? '') ?>">
                        </a>
                        <div class="carousel-meta">
                            <span class="text-success">S <?= (int) $row['seeders'] ?></span>
                            <span class="text-danger">L <?= (int) $row['leechers'] ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <button class="carousel-btn next" type="button">›</button>
    </div>
    <!-- === /Torrent carousel === -->
    <?php
    block_end();

    // Grid
    block_begin(__('Grid'));
    ?>
    <!-- === Torrent grid === -->
    <div class="home-grid">
        <?php foreach (array_slice($torrents, 0, 12) as $row) : ?>
            <div class="home-grid-item">
                <a href="<?= e(url('torrent/view/' . (int) $row['id'])) ?>">
                    <img src="<?= e(data_uri(IMAGE_PATH . '/' . $row['image1'])) ?>" alt="">
                </a>
                <div class="text-center small mt-1">
                    <?= e(CutName($row['name'] ?? '', 18)) ?><br>
                    <span class="text-success"><b>S</b> <?= (int) $row['seeders'] ?></span>
                    <span class="text-danger"><b>L</b> <?= (int) $row['leechers'] ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <!-- === /Torrent grid === -->
    <?php
    block_end();
endif;

// ------------------------------------------------------------------
// Torrent table
// ------------------------------------------------------------------
block_begin(__('Torrent'));

if (!empty(CONFIG['MEMBERSONLY']) && !Auth::check()) :
    echo '<p class="text-center">' . e(__('Members Only')) . '</p>';
elseif (!$canViewTorrents) :
    echo '<p class="text-center">' . e(__('No Torrent View')) . '</p>';
else :
    $tableRows = DB::run(
        "SELECT t.*, c.name AS cat_name, c.parent_cat AS cat_parent, c.image AS cat_pic,
                u.username, u.privacy,
                IF(t.numratings < 2, NULL, ROUND(t.ratingsum / t.numratings, 1)) AS rating
         FROM torrents t
         LEFT JOIN categories c ON c.id = t.category
         LEFT JOIN users u ON u.id = t.owner
         WHERE t.visible = 'yes' AND t.banned = 'no'
         ORDER BY t.sticky DESC, t.added DESC
         LIMIT 25"
    )->fetchAll(PDO::FETCH_ASSOC);

    if ($tableRows === []) :
        echo '<p class="text-center text-muted">' . e(__('No Torrent Found')) . '</p>';
    else :
        ?>
        <!-- === Browse torrents link === -->
        <div class="text-center mb-2">
            <a href="<?= e(url('torrents/browse')) ?>" class="ttbtn">
                <?= e(__('Browse Torrents')) ?>
            </a>
        </div>
        <!-- === /Browse torrents link === -->
        <?php
        TableHelper::torrentTable($tableRows);
    endif;

    if (Auth::check()) {
        DB::run(
            'UPDATE users SET last_browse = ? WHERE id = ?',
            [time(), $userId]
        );
    }
endif;

block_end();

// ------------------------------------------------------------------
// Visited users
// ------------------------------------------------------------------
block_begin(__('Visited Users'));

$visitors = DB::run(
    "SELECT id, avatar
     FROM users
     WHERE enabled = 'yes'
       AND status = 'confirmed'
       AND privacy != 'strong'
       AND last_access >= DATE_SUB(NOW(), INTERVAL 1 DAY)
     ORDER BY last_access DESC
     LIMIT 60"
)->fetchAll(PDO::FETCH_ASSOC);

if ($visitors === []) {
    echo '<p class="text-center text-muted">—</p>';
} else {
    echo '<div class="p-2" style="line-height:1.8">';

    foreach ($visitors as $v) {
        $avatar = !empty($v['avatar'])
            ? data_uri(AVATAR_PATH . '/' . $v['avatar'])
            : url('storage/theme/default/images/misc/default_avatar.webp');
        ?>
        <a href="<?= e(url('profile/view/' . (int) $v['id'])) ?>">
            <img src="<?= e($avatar) ?>" width="20" height="20" alt="" class="rounded"
                 style="object-fit:cover;margin:2px;">
        </a>
        <?php
    }

    echo '</div>';
}

block_end();

// ------------------------------------------------------------------
// Disclaimer
// ------------------------------------------------------------------
if (!empty(CONFIG['DISCLAIMERON'])) {
    block_begin(__('Disclaimer'));
    echo '<div class="p-2 small">' . (__('Dliscaimer Text')) . '</div>';
    block_end();
}

theme_footer();