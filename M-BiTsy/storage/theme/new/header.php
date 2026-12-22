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
 * Open on wide screen. closed on small.
 */

$GLOBALS['tstart'] = $GLOBALS['tstart'] ?? microtime(true);

$pageTitle     = (string) ($GLOBALS['page_title'] ?? (CONFIG['SITENAME'] ?? 'Site'));
$isLoggedIn    = Auth::check();
$userId        = Auth::id();
$user          = Auth::user();
$charset       = (string) (CONFIG['CHARSET'] ?? 'UTF-8');
$siteName      = (string) (CONFIG['SITENAME'] ?? 'Site');
$defaultAvatar = url('storage/theme/default/images/misc/default_avatar.webp');
$viewTorrents  = (string) ($user->view_torrents ?? $user->torrents ?? 'yes');

$hideSidebar = in_array($_GET['url'] ?? '', CONFIG['ISURL'] ?? [], true);

// Unread PMs (navbar + icon score)
$messages   = [];
$unreadmail = 0;
if ($isLoggedIn) {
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
}

// Quick-link scores — map to your real user columns as needed
$bonusPoints = (int) ($user->seedbonus ?? $user->bonus ?? 0);
$ratioRaw    = $user->ratio ?? null;
$ratioText   = $ratioRaw !== null ? number_format((float) $ratioRaw, 2) : '—';
$invites     = (int) ($user->invites ?? 0);
$warnings    = (int) ($user->warned ?? $user->modcomment_warns ?? 0);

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
    <link href="<?= e(url('storage/theme/new/default_style.css')) ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/9.15.6/styles/atom-one-dark.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.3/jquery.min.js"></script>
</head>
<body<?= $hideSidebar ? ' class="sidebar-collapsed"' : '' ?>>

    <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

    <div class="app">

        <?php if (!$hideSidebar) : ?>
            <aside class="sidebar" id="sidebar" aria-label="Sidebar">
                <div class="sidebar-inner">
                    <div class="sidebar-header">
                        <a href="<?= e(url()) ?>" class="sidebar-brand">
                            <img src="<?= e(url('storage/theme/default/images/misc/logo.png')) ?>" alt="<?= e($siteName) ?>">
                            <div class="sidebar-brand-text">
                                <h2><?= e($siteName) ?></h2>
                                <p><?= e(__('Tracker')) ?></p>
                            </div>
                        </a>
                        <button type="button" class="sidebar-collapse-btn" id="sidebarCollapse" title="<?= e(__('Collapse sidebar')) ?>" aria-label="<?= e(__('Collapse sidebar')) ?>">
                            <i class="fa fa-angle-left"></i>
                        </button>
                    </div>

                    <div class="sidebar-scroll">
                        <?php
                        // ── User card (logged-in only) ──────────────────────────────────
                        if ($isLoggedIn && $user) :
                            $defaultAvatar = url('storage/theme/default/images/misc/default_avatar.webp');
                            $avatarFile    = (string) ($user->avatar ?? '');
                            $avatar        = $avatarFile !== ''
                                ? (data_uri(AVATAR_PATH . '/' . basename($avatarFile)) ?? $defaultAvatar)
                                : $defaultAvatar;

                            $downloaded = (float) ($user->downloaded ?? 0);
                            $uploaded   = (float) ($user->uploaded ?? 0);
                            $userratio  = $downloaded > 0 ? number_format($uploaded / $downloaded, 2) : '—';
                            $bonus      = (int) ($user->seedbonus ?? $user->bonus ?? 0);

                            $usedSlots = 0;
                            try {
                                $usedSlots = (int) DB::run(
                                    "SELECT COUNT(DISTINCT torrent) FROM peers WHERE userid = ? AND seeder = 'no'",
                                    [$userId]
                                )->fetchColumn();
                            } catch (Throwable $e) {
                                // ignore
                            }
                            $maxSlots = (int) ($user->maxslots ?? 0);
                            $slots    = number_format($maxSlots) . '/' . number_format($usedSlots);
                            $displayName = function_exists('coloredname') ? coloredname((int) $userId) : e((string) ($user->username ?? 'User'));
                        ?>
                            <section class="side-section side-user">
                                <div class="side-user-avatar">
                                    <a href="<?= e(url('profile/view/' . $userId)) ?>">
                                        <img src="<?= e($avatar) ?>" alt="">
                                    </a>
                                </div>
                                <div class="side-user-name"><?= $displayName ?></div>
                                <ul class="side-user-stats">
                                    <li>
                                        <span><?= e(__('Ratio')) ?></span>
                                        <strong><?= get_ratio_color($userratio) ?></strong>
                                    </li>
                                    <li>
                                        <span><?= e(__('Download')) ?></span>
                                        <strong><?= e(mksize((int) $downloaded)) ?></strong>
                                    </li>
                                    <li>
                                        <span><?= e(__('Upload')) ?></span>
                                        <strong><?= e(mksize((int) $uploaded)) ?></strong>
                                    </li>
                                    <li>
                                        <span><?= e(__('Bonus')) ?></span>
                                        <strong><a href="<?= e(url('bonus/view')) ?>"><?= number_format($bonus) ?></a></strong>
                                    </li>
                                    <li>
                                        <span><?= e(__('Slots')) ?></span>
                                        <strong><?= e($slots) ?></strong>
                                    </li>
                                    <li>
                                        <span><?= e(__('Class')) ?></span>
                                        <strong><?= e((string) ($user->level ?? '')) ?></strong>
                                    </li>
                                </ul>
                                <div class="side-user-actions">
                                    <a href="<?= e(url('profile/view/' . $userId)) ?>" class="ttbtn side-btn"><?= e(__('Profile')) ?></a>
                                    <?php if (Auth::isStaff() || ($user->control_panel ?? '') === 'yes') : ?>
                                        <a href="<?= e(url('admin/admincp')) ?>" class="ttbtn side-btn"><?= e(__('Staff')) ?></a>
                                    <?php endif; ?>
                                </div>
                            </section>
                        <?php elseif (!$isLoggedIn && empty(CONFIG['MEMBERSONLY'])) : ?>
                            <section class="side-section side-user side-guest">
                                <div class="side-user-actions">
                                    <a href="<?= e(url('authorise/login')) ?>" class="ttbtn side-btn"><?= e(__('Login')) ?></a>
                                    <a href="<?= e(url('authorise/signup')) ?>" class="ttbtn side-btn"><?= e(__('Signup')) ?></a>
                                </div>
                            </section>
                        <?php endif; ?>

                        <?php
                        // ── Main navigation ─────────────────────────────────────────────
                        // Show for logged-in users, or guests on public sites
                        $showNav = $isLoggedIn || empty(CONFIG['MEMBERSONLY']);
                        if ($showNav) :
                            $viewTorrents = $isLoggedIn
                                ? (string) ($user->view_torrents ?? $user->torrents ?? 'yes')
                                : 'yes';

                            $canSeeTorrents = $viewTorrents === 'yes'
                                || ($viewTorrents === 'no' && !empty(CONFIG['MEMBERSONLY']));

                            $canUpload = true;
                            if ($isLoggedIn && !empty(CONFIG['UPLOADERSONLY'])) {
                                $uploadLevels = ['VIP', 'Moderator', 'Super Moderator', 'Administrator'];
                                $canUpload = in_array((string) ($user->level ?? ''), $uploadLevels, true);
                            }

                            $currentUrl = (string) ($_GET['url'] ?? '');
                            $isActive = static function (string $needle) use ($currentUrl): string {
                                return str_starts_with($currentUrl, $needle) ? ' active' : '';
                            };
                        ?>
                            <section class="side-section side-user">
                                <nav class="side-nav" aria-label="<?= e(__('Main')) ?>">
                                    <a href="<?= e(url()) ?>" class="side-nav-link<?= $currentUrl === '' || $currentUrl === 'home' ? ' active' : '' ?>">
                                        <i class="fa fa-home"></i>
                                        <span><?= e(__('Home')) ?></span>
                                    </a>

                                    <?php if ($canSeeTorrents) : ?>

                                        <a href="<?= e(url('torrents/browse')) ?>" class="side-nav-link<?= $isActive('torrents/browse') ?>">
                                            <i class="fa fa-list"></i>
                                            <span><?= e(__('Browse')) ?></span>
                                        </a>
                                        <a href="<?= e(url('torrents/search')) ?>" class="side-nav-link<?= $isActive('torrents/search') ?>">
                                            <i class="fa fa-search"></i>
                                            <span><?= e(__('Search')) ?></span>
                                        </a>
                                        <a href="<?= e(url('torrents/catalog')) ?>" class="side-nav-link<?= $isActive('torrents/catalog') ?>">
                                            <i class="fa fa-th"></i>
                                            <span><?= e(__('Catalog')) ?></span>
                                        </a>
                                        <?php if ($isLoggedIn && $canUpload) : ?>
                                            <a href="<?= e(url('upload/torrent')) ?>" class="side-nav-link<?= $isActive('upload') ?>">
                                                <i class="fa fa-upload"></i>
                                                <span><?= e(__('Upload')) ?></span>
                                            </a>
                                        <?php endif; ?>


                                    <?php endif; ?>

                                    <?php if (!empty(CONFIG['FORUMS'])) : ?>
                                        <a href="<?= e(url('forum/view')) ?>" class="side-nav-link<?= $isActive('forum') ?>">
                                            <i class="fa fa-comments"></i>
                                            <span><?= e(__('Forums')) ?></span>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($isLoggedIn && ($user->view_users ?? '') === 'yes') : ?>
                                        <a href="<?= e(url('users/members')) ?>" class="side-nav-link<?= $isActive('users') ?>">
                                            <i class="fa fa-users"></i>
                                            <span><?= e(__('Members')) ?></span>
                                        </a>
                                    <?php endif; ?>

                                    <a href="<?= e(url('request/view')) ?>" class="side-nav-link<?= $isActive('request') ?>">
                                        <i class="fa fa-hand-paper"></i>
                                        <span><?= e(__('Requests')) ?></span>
                                    </a>

                                    <?php if ($isLoggedIn) : ?>
                                        <a href="<?= e(url('bonus/view')) ?>" class="side-nav-link<?= $isActive('bonus') ?>">
                                            <i class="fa fa-coins"></i>
                                            <span><?= e(__('Bonus')) ?></span>
                                        </a>
                                    <?php endif; ?>

                                    <a href="<?= e(url('topten/view')) ?>" class="side-nav-link<?= $isActive('topten') ?>">
                                        <i class="fa fa-trophy"></i>
                                        <span><?= e(__('Top 10')) ?></span>
                                    </a>

                                    <a href="<?= e(url('rule/view')) ?>" class="side-nav-link<?= $isActive('rule') ?>">
                                        <i class="fa fa-book"></i>
                                        <span><?= e(__('Rules')) ?></span>
                                    </a>

                                    <a href="<?= e(url('faq/view')) ?>" class="side-nav-link<?= $isActive('faq') ?>">
                                        <i class="fa fa-question-circle"></i>
                                        <span><?= e(__('Faqs')) ?></span>
                                    </a>
                                </nav>
                            </section>
                        <?php endif; ?>
<?php require THEME_PATH . '/default/block/style_block.php'; ?>

                    </div>
                    
            </aside>
        <?php endif; ?>

        <div class="main-column">

            <nav class="tt_navbar">
                <div class="nav-inner">
                    <div class="nav-left">
                        <?php if (!$hideSidebar) : ?>
                            <button type="button" class="menu-toggle" id="menuToggle" aria-label="<?= e(__('Menu')) ?>">
                                <i class="fa fa-bars"></i>
                            </button>
                            <button type="button" class="sidebar-expand-btn" id="sidebarExpand" title="<?= e(__('Open sidebar')) ?>" aria-label="<?= e(__('Open sidebar')) ?>">
                                <i class="fa fa-bars"></i>
                            </button>
                        <?php endif; ?>

                        <a href="<?= e(url()) ?>" class="nav-brand-mobile">
                            <img src="<?= e(url('storage/theme/default/images/misc/logo.png')) ?>" alt="<?= e($siteName) ?>">
                        </a>

                        <?php if ($isLoggedIn) : ?>
                            <form class="nav-search" method="get" action="<?= e(url('forum/search')) ?>">
                                <input
                                    type="search"
                                    name="keywords"
                                    id="keywords"
                                    placeholder="<?= e(__('Search...')) ?>"
                                    autocomplete="off">
                            </form>
                        <?php endif; ?>
                    </div>

                    <?php if ($isLoggedIn) : ?>
                        <div class="nav-center" aria-label="<?= e(__('Quick links')) ?>">
                            <a class="nav-quick" title="<?= e(__('Uploaded')) ?>">
                                <i class="fa fa-arrow-up"></i>
                                <span class="nav-score"><?= e(mksize((int) $uploaded)) ?></span>
                            </a>

                            <a class="nav-quick" title="<?= e(__('Downloaded')) ?>">
                                <i class="fa fa-arrow-down"></i>
                                <span class="nav-score">><?= e(mksize((int) $downloaded)) ?></span>
                            </a>

                            <a href="<?= e(url('bonus/view')) ?>" class="nav-quick" title="<?= e(__('Bonus')) ?>">
                                <i class="fa fa-coins"></i>
                                <span class="nav-score"><?= $bonusPoints > 9999 ? '9999+' : $bonusPoints ?></span>
                            </a>

                            <a href="<?= e(url('message/mailbox')) ?>" class="nav-quick" title="<?= e(__('Messages')) ?>">
                                <i class="fa fa-envelope"></i>
                                <?php if ($unreadmail > 0) : ?>
                                    <span class="nav-score warn"><?= $unreadmail > 99 ? '99+' : $unreadmail ?></span>
                                <?php endif; ?>
                            </a>

                            <?php if ($viewTorrents === 'yes' || ($viewTorrents === 'no' && !empty(CONFIG['MEMBERSONLY']))) : ?>
                                <a href="<?= e(url('torrents/browse')) ?>" class="nav-quick" title="<?= e(__('Browse')) ?>">
                                    <i class="fa fa-list"></i>
                                </a>
                                <a href="<?= e(url('torrents/search')) ?>" class="nav-quick" title="<?= e(__('Search')) ?>">
                                    <i class="fa fa-search"></i>
                                </a>
                            <?php endif; ?>

                            <a href="<?= e(url('request/view')) ?>" class="nav-quick" title="<?= e(__('Requests')) ?>">
                                <i class="fa fa-hand-paper"></i>
                            </a>

                            <a href="<?= e(url('topten/view')) ?>" class="nav-quick" title="<?= e(__('Top 10')) ?>">
                                <i class="fa fa-trophy"></i>
                            </a>

                            <?php if (!empty(CONFIG['FORUMS'])) : ?>
                                <a href="<?= e(url('forum/view')) ?>" class="nav-quick" title="<?= e(__('Forums')) ?>">
                                    <i class="fa fa-comments"></i>
                                </a>
                            <?php endif; ?>

                            <a href="<?= e(url('profile/view/' . $userId)) ?>" class="nav-quick" title="<?= e(__('Ratio')) ?>: <?= e($ratioText) ?>">
                                <i class="fa fa-chart-line"></i>
                                <span class="nav-score ok"><?= e($ratioText) ?></span>
                            </a>

                            <?php if ($invites > 0) : ?>
                                <a href="<?= e(url('invite/view')) ?>" class="nav-quick" title="<?= e(__('Invites')) ?>">
                                    <i class="fa fa-user-plus"></i>
                                    <span class="nav-score"><?= $invites ?></span>
                                </a>
                            <?php else : ?>
                                <a href="<?= e(url('rule/view')) ?>" class="nav-quick" title="<?= e(__('Rules')) ?>">
                                    <i class="fa fa-book"></i>
                                    <?php if ($warnings > 0) : ?>
                                        <span class="nav-score warn"><?= $warnings ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php else : ?>
                        <div class="nav-center"></div>
                    <?php endif; ?>

                    <div class="nav-right">
                        <?php if ($isLoggedIn) : ?>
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
                                                        alt="">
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
                                    alt="<?= e(__('Profile')) ?>">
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

            <div class="portalmain">