<?php

declare(strict_types=1);

use Backend\Libs\Auth;
use Backend\Libs\DB;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Default theme layout (header + left/right sidebars + footer).
 *
 * Flow for new readers
 * --------------------
 * 1. theme_header($title) sets $GLOBALS['page_title'] and requires this file.
 * 2. This file prints <head>, navbar, left sidebar, then opens <div class="portalmain">.
 * 3. The page script outputs its HTML into portalmain.
 * 4. theme_footer() requires footer.php (or the rest of this file if you keep
 *    header+footer in one file) and closes the layout.
 *
 * Assets
 * ------
 * CSS:  storage/theme/default/default_style.css
 * Blocks (sidebars): storage/theme/default/block/*.php
 * Shared JS: storage/theme/default/js/*
 *
 * Sidebar visibility
 * ------------------
 * CONFIG['ISURL'] lists routes that hide both sidebars (login, signup, …).
 */

// -----------------------------------------------------------------------------
// Setup
// -----------------------------------------------------------------------------

$GLOBALS['tstart'] = $GLOBALS['tstart'] ?? microtime(true);

$pageTitle     = (string) ($GLOBALS['page_title'] ?? (CONFIG['SITENAME'] ?? 'Site'));
$isLoggedIn    = Auth::check();
$userId        = Auth::id();
$user          = Auth::user();
$charset       = (string) (CONFIG['CHARSET'] ?? 'UTF-8');
$siteName      = (string) (CONFIG['SITENAME'] ?? 'Site');
$defaultAvatar = url('storage/theme/default/images/misc/default_avatar.webp');

// Permission used by the mobile torrent links.
$viewTorrents = (string) ($user->view_torrents ?? $user->torrents ?? 'yes');

?>
<!DOCTYPE html>
<html lang="<?= e(__('en')) ?>">
<head>
    <meta charset="<?= e($charset) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="M-jay">
    <meta name="description" content="<?= e(__('M-BiTsy is a feature packed and highly customisable PHP/PDO based BitTorrent tracker.')) ?>">
    <title><?= e($pageTitle) ?></title>

    <link rel="icon" href="<?= e(url('storage/theme/default/images/misc/icon.png')) ?>" type="image/png">
    <link rel="apple-touch-icon" href="<?= e(url('storage/theme/default/images/misc/icon.png')) ?>">

    <script src="https://kit.fontawesome.com/2da665f0cd.js" crossorigin="anonymous"></script>
    <link href="<?= e(url('storage/theme/default/default_style.css')) ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/9.15.6/styles/atom-one-dark.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.3/jquery.min.js"></script>
</head>
<body>

<?php // ===================================================================== ?>
<?php // Navbar                                                              ?>
<?php // ===================================================================== ?>

<nav class="tt_navbar">

    <!-- Mobile slide-out menu -->
    <div class="mobile-nav" id="mobileNav">
        <div class="mobile-nav-inner">
            <a href="<?= e(url()) ?>"><b><?= e(__('Home')) ?></b></a>

            <?php if ($viewTorrents === 'yes' || ($viewTorrents === 'no' && !empty(CONFIG['MEMBERSONLY']))) : ?>
                <a href="<?= e(url('torrents/search')) ?>"><b><?= e(__('Search')) ?></b></a>
                <a href="<?= e(url('torrents/browse')) ?>"><b><?= e(__('Browse')) ?></b></a>
                <a href="<?= e(url('torrents/catalog')) ?>"><b><?= e(__('Catalog')) ?></b></a>
            <?php endif; ?>

            <?php if (!empty(CONFIG['FORUMS'])) : ?>
                <a href="<?= e(url('forum/view')) ?>"><b><?= e(__('Forums')) ?></b></a>
            <?php endif; ?>

            <?php if ($isLoggedIn && ($user->view_users ?? '') === 'yes') : ?>
                <a href="<?= e(url('users/members')) ?>"><b><?= e(__('Members')) ?></b></a>
            <?php endif; ?>

            <a href="<?= e(url('request/view')) ?>"><b><?= e(__('Request')) ?></b></a>
            <a href="<?= e(url('bonus/view')) ?>"><b><?= e(__('Bonus')) ?></b></a>
            <a href="<?= e(url('topten/view')) ?>"><b><?= e(__('Top 10')) ?></b></a>
            <a href="<?= e(url('rule/view')) ?>"><b><?= e(__('Rules')) ?></b></a>
            <a href="<?= e(url('faq/view')) ?>"><b><?= e(__('Faqs')) ?></b></a>
        </div>
    </div>

    <div class="nav-inner">
        <div class="nav-left">
            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Menu">
                <i class="fa fa-bars"></i>
            </button>

            <a href="<?= e(url()) ?>" class="nav-brand">
                <img src="<?= e(url('storage/theme/default/images/misc/logo.png')) ?>" alt="<?= e($siteName) ?>">
            </a>

            <?php if ($isLoggedIn) : ?>
                <form class="nav-search" method="get" action="<?= e(url('forum/search')) ?>">
                    <input
                        type="search"
                        name="keywords"
                        id="keywords"
                        placeholder="<?= e(__('Search...')) ?>"
                    >
                </form>
            <?php endif; ?>
        </div>

        <div class="nav-right">
            <?php if ($isLoggedIn) : ?>

                <?php
                // Latest unread PMs for the navbar dropdown (max 3).
                $messages = DB::run(
                    "SELECT messages.*, users.avatar, users.username, users.class, `groups`.Color
                     FROM messages
                     LEFT JOIN users ON users.id = messages.sender
                     LEFT JOIN `groups` ON `groups`.group_id = users.class
                     WHERE receiver = ?
                       AND unread = 'yes'
                       AND location IN ('in', 'both')
                     ORDER BY messages.id DESC
                     LIMIT 3",
                    [$userId]
                )->fetchAll(PDO::FETCH_ASSOC);

                $unreadmail = count($messages);
                ?>

                <!-- Messages dropdown -->
                <div class="dropdown" id="msgDropdown">
                    <div class="nav-icon" onclick="toggleDropdown('msgDropdown')" role="button" tabindex="0">
                        <i class="fa fa-envelope"></i>
                        <?php if ($unreadmail > 0) : ?>
                            <span class="badge"><?= (int) $unreadmail ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-menu">
                        <?php if ($unreadmail === 0) : ?>
                            <div class="dropdown-header"><?= e(__('No new messages')) ?></div>
                        <?php else : ?>
                            <?php foreach ($messages as $message) : ?>
                                <?php
                                $msgAvatar = !empty($message['avatar'])
                                    ? (data_uri(AVATAR_PATH . '/' . basename((string) $message['avatar'])) ?? $defaultAvatar)
                                    : $defaultAvatar;

                                $msgColor = (string) ($message['Color'] ?? '#000000');
                                if ($msgColor !== '' && $msgColor[0] !== '#') {
                                    $msgColor = '#' . $msgColor;
                                }
                                ?>
                                <a href="<?= e(url('message/view/' . (int) $message['id'] . '/inbox')) ?>" class="dropdown-item">
                                    <div class="d-flex align-items-center gap-2">
                                        <img
                                            src="<?= e($msgAvatar) ?>"
                                            style="width:36px;height:36px;border-radius:50%;object-fit:cover;"
                                            alt=""
                                        >
                                        <div>
                                            <div>
                                                <?= e(__('PM by')) ?>
                                                <span style="color:<?= e($msgColor) ?>">
                                                    <?= e((string) ($message['username'] ?? '')) ?>
                                                </span>
                                            </div>
                                            <small><?= e((string) ($message['added'] ?? '')) ?></small>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <a href="<?= e(url('message/mailbox')) ?>" class="dropdown-item text-center">
                            <?= e(__('See all messages')) ?>
                        </a>
                    </div>
                </div>

                <!-- User menu -->
                <?php
                $userAvatarFile = (string) ($user->avatar ?? '');
                $userAvatar     = $userAvatarFile !== ''
                    ? (data_uri(AVATAR_PATH . '/' . basename($userAvatarFile)) ?? $defaultAvatar)
                    : $defaultAvatar;
                ?>
                <div class="dropdown" id="userDropdown">
                    <img
                        src="<?= e($userAvatar) ?>"
                        class="user-avatar"
                        onclick="toggleDropdown('userDropdown')"
                        alt="<?= e(__('Profile')) ?>"
                    >
                    <div class="dropdown-menu">
                        <a href="<?= e(url('profile/view/' . $userId)) ?>" class="dropdown-item">
                            <?= e(__('Profile')) ?>
                        </a>
                        <?php if (Auth::isStaff()) : ?>
                            <a href="<?= e(url('admin/admincp')) ?>" class="dropdown-item">
                                <?= e(__('Staff')) ?>
                            </a>
                        <?php endif; ?>
                        <a href="<?= e(url('authorise/logout')) ?>" class="dropdown-item">
                            <?= e(__('Logout')) ?>
                        </a>
                    </div>
                </div>

            <?php else : ?>
                <a href="<?= e(url('authorise/login')) ?>" class="ttbtn"><?= e(__('Login')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php // ===================================================================== ?>
<?php // Layout: left sidebar | main | right sidebar                         ?>
<?php // ===================================================================== ?>

<div class="container">
    <div class="layout">

        <!-- Left sidebar -->
        <div class="portal_sidebar">
            <?php if (!in_array($_GET['url'], CONFIG['ISURL'])) : ?>
                <?php
                require THEME_PATH . '/default/block/login_block.php';
                require THEME_PATH . '/default/block/style_block.php';
                require THEME_PATH . '/default/block/maincats_block.php';
                require THEME_PATH . '/default/block/popular_block.php';
                require THEME_PATH . '/default/block/latestuploads_block.php';
                require THEME_PATH . '/default/block/mostactivetorrents_block.php';
                require THEME_PATH . '/default/block/latestimages_block.php';
                ?>
            <?php endif; ?>
        </div>

        <!-- Main content: page body is rendered here by the app -->
        <div class="portalmain">