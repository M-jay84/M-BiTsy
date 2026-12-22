<?php

declare(strict_types=1);

use Backend\Libs\Auth;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Admin CP header: navbar + sidebar shell.
 * Content is rendered after this file; closed by admin_footer.php.
 */

// ------------------------------------------------------------------
// Timing + current user
// ------------------------------------------------------------------
$GLOBALS['tstart'] = $GLOBALS['tstart'] ?? microtime(true);

$user = Auth::user();
$uid  = Auth::id();

// ------------------------------------------------------------------
// Avatar
// ------------------------------------------------------------------
$defaultAvatar = url('storage/theme/default/images/misc/default_avatar.webp');
$avatarFile    = trim((string) ($user->avatar ?? ''));
$avatar        = $defaultAvatar;

if ($avatarFile !== '') {
    data_uri($avatar);
}

// ------------------------------------------------------------------
// Page title / charset / site name
// ------------------------------------------------------------------
$pageTitle = (string) (
    $TITLE
    ?? $GLOBALS['page_title']
    ?? (__('Admin') . ' CP')
);

$charset  = (string) (CONFIG['CHARSET'] ?? 'UTF-8');
$siteName = (string) (CONFIG['SITENAME'] ?? 'Site');
?>
<!DOCTYPE html>
<html lang="<?= __("en") ?>">

<head>
    <meta charset="<?= e($charset) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="M-jay">
    <title><?= e($pageTitle) ?></title>
    
    <link rel="icon" href="<?= e(url('storage/theme/default/images/misc/icon.png')) ?>" type="image/png">
    <link rel="apple-touch-icon" href="<?= e(url('storage/theme/default/images/misc/icon.png')) ?>">

    <script src="https://kit.fontawesome.com/2da665f0cd.js" crossorigin="anonymous"></script>
    <link href="<?= e(url('storage/theme/default/default_style.css')) ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/9.15.6/styles/atom-one-dark.min.css">
    <style>
        /* =====================
   ADMIN
===================== */

        .admin-wrapper {
            display: flex;
            min-height: calc(100vh - 58px);
        }

        .admin-sidebar {
            width: 280px;
            background: #0b1b31;
            border-right: 1px solid #16466f;
            flex-shrink: 0;
            overflow-y: auto;
            padding: 12px 0;
        }

        .admin-sidebar .menu-section {
            margin-bottom: 4px;
        }

        .admin-sidebar .menu-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 11px 16px;
            background: #10233f;
            color: #e2efff;
            font-weight: 600;
            cursor: pointer;
            border-left: 3px solid transparent;
            transition: all 0.2s ease;
            user-select: none;
        }

        .admin-sidebar .menu-header:hover {
            background: #163052;
            border-left-color: #60b8f5;
        }

        .admin-sidebar .menu-header.active {
            background: #16466f;
            border-left-color: #8ecbff;
            color: #fff;
        }

        .admin-sidebar .menu-header i.arrow {
            transition: transform 0.2s ease;
            font-size: 12px;
        }

        .admin-sidebar .menu-header.active i.arrow {
            transform: rotate(90deg);
        }

        .admin-sidebar .menu-items {
            display: none;
            background: #081426;
            padding: 6px 0;
        }

        .admin-sidebar .menu-items.open {
            display: block;
        }

        .admin-sidebar .menu-items a {
            display: block;
            padding: 8px 16px 8px 28px;
            color: #c8d9eb;
            font-size: 14px;
            border-left: 3px solid transparent;
            transition: all 0.15s ease;
        }

        .admin-sidebar .menu-items a:hover {
            background: #163052;
            color: #8ecbff;
            border-left-color: #60b8f5;
        }

        .admin-sidebar .menu-items a.active {
            background: #16466f;
            color: #fff;
            border-left-color: #8ecbff;
            font-weight: 600;
        }

        /* =====================
   ADMIN CONTENT
===================== */

        .admin-content {
            flex: 1;
            padding: 20px;
            overflow-x: auto;
            background: #081426;
        }

        /* =====================
   ADMIN NAVBAR
===================== */

        .admin-navbar {
            background: #0b1b31;
            border-bottom: 1px solid #16466f;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 16px;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .admin-navbar .brand img {
            height: 40px;
        }

        .admin-navbar .user-area {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .admin-navbar .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 2px solid #60b8f5;
            cursor: pointer;
            object-fit: cover;
        }

        /* =====================
   DROPDOWN
===================== */

        .dropdown {
            position: relative;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 8px;
            background: #10233f;
            border: 1px solid #16466f;
            border-radius: 8px;
            min-width: 180px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.5);
            z-index: 200;
            overflow: hidden;
        }

        .dropdown.open .dropdown-menu {
            display: block;
        }

        .dropdown-menu a {
            display: block;
            padding: 10px 14px;
            color: #c8d9eb;
            border-bottom: 1px solid #16466f;
        }

        .dropdown-menu a:last-child {
            border-bottom: none;
        }

        .dropdown-menu a:hover {
            background: #16466f;
            color: #8ecbff;
        }

        /* =====================
   SETTINGS
===================== */

        .settings-section {
            margin-bottom: 2rem;
        }

        .settings-section-title {
            margin-bottom: 0.75rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #16466f;
            color: #e2efff;
        }

        .setting-description {
            display: block;
            margin-top: 0.35rem;
            font-size: 0.8rem;
            font-weight: normal;
            color: #9bb3cc;
            line-height: 1.35;
        }

        .setting-location {
            display: block;
            margin-top: 0.25rem;
            font-size: 0.75rem;
            font-weight: normal;
            color: #60b8f5;
        }

        .setting-field {
            min-width: 220px;
        }

        .setting-field textarea {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-size: 0.85rem;
        }

        .setting-row-controls {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .setting-row-controls>.flex-grow-1 {
            flex: 1 1 180px;
            min-width: 0;
        }

        /* =====================
   RESPONSIVE
===================== */

        @media (max-width: 900px) {
            .admin-sidebar {
                position: fixed;
                left: -280px;
                top: 58px;
                bottom: 0;
                z-index: 90;
                transition: left 0.25s ease;
            }

            .admin-sidebar.open {
                left: 0;
            }

            .admin-content {
                padding: 15px;
            }
        }

        @media (max-width: 600px) {
            .setting-field {
                min-width: 140px;
            }
        }
    </style>
</head>

<body>
    <!-- === Admin navbar === -->
    <div class="admin-navbar">
        <div style="display:flex;align-items:center;gap:12px;">
            <button type="button" onclick="toggleSidebar()" id="sidebarToggle"
                style="background:none;border:none;color:#c9c9c9;font-size:1.3rem;cursor:pointer;display:none;"
                aria-label="Menu">
                <i class="fa fa-bars"></i>
            </button>
            <a href="<?= e(url()) ?>" class="brand">
                <img src="<?= e(url('storage/theme/default/images/misc/logo.pmg')) ?>" alt="<?= e($siteName) ?>">
            </a>
            <strong style="color:#60a5fa;margin-left:8px;"><a href="<?= e(url('admin/admincp')) ?>"><?= e(__('Admin')) ?></a></strong>
        </div>
        <div class="user-area">
            <div class="dropdown" id="userDropdown">
                <img src="<?= e($avatar) ?>" class="user-avatar" onclick="toggleDropdown('userDropdown')" alt="">
                <div class="dropdown-menu">
                    <a href="<?= e(url('profile/view/' . $uid)) ?>"><?= e(__('Profile')) ?></a>
                    <a href="<?= e(url('admin/admincp')) ?>"><?= e(__('Staff')) ?></a>
                    <a href="<?= e(url('authorise/logout')) ?>"><?= e(__('Logout')) ?></a>
                </div>
            </div>
        </div>
    </div>
    <!-- === /Admin navbar === -->

    <div class="admin-wrapper">
        <!-- === Admin sidebar === -->
        <div class="admin-sidebar" id="adminSidebar">
            <!-- Home -->
            <div class="menu-section">
                <div class="menu-header active" onclick="toggleMenu(this)">
                    <span><i class="fa fa-home"></i> <?= e(__('Home')) ?></span>
                    <i class="fa fa-chevron-right arrow"></i>
                </div>
                <div class="menu-items open">
                    <a href="<?= e(url()) ?>"><?= e(__('Home')) ?></a>
                    <a href="<?= e(url('admin/admincp')) ?>"><?= e(__('Admin')) ?></a>
                </div>
            </div>

            <!-- Users -->
            <div class="menu-section">
                <div class="menu-header" onclick="toggleMenu(this)">
                    <span><i class="fa fa-users"></i> <?= e(__('Users')) ?></span>
                    <i class="fa fa-chevron-right arrow"></i>
                </div>
                <div class="menu-items">
                    <a href="<?= e(url('users/search')) ?>"><?= e(__('User Search')) ?></a>
                    <a href="<?= e(url('group/view')) ?>"><?= e(__('Groups')) ?></a>
                    <a href="<?= e(url('ban/admin')) ?>"><?= e(__('Banned')) ?></a>
                    <a href="<?= e(url('warning/admin')) ?>"><?= e(__('Warnings')) ?></a>
                    <a href="<?= e(url('inactive/view/30')) ?>"><?= e(__('Inactive')) ?></a>
                    <a href="<?= e(url('invite/admin')) ?>"><?= e(__('Invites')) ?></a>
                    <a href="<?= e(url('invite/pending')) ?>"><?= e(__('Pending')) ?></a>
                    <a href="<?= e(url('cheat/view')) ?>"><?= e(__('Cheat Suspects')) ?></a>
                    <a href="<?= e(url('cheat/duplicateip')) ?>"><?= e(__('Duplicate IP')) ?></a>
                </div>
            </div>

            <!-- Content -->
            <div class="menu-section">
                <div class="menu-header" onclick="toggleMenu(this)">
                    <span><i class="fa fa-folder"></i> <?= e(__('Content')) ?></span>
                    <i class="fa fa-chevron-right arrow"></i>
                </div>
                <div class="menu-items">
                    <a href="<?= e(url('categorie/view')) ?>"><?= e(__('Categories')) ?></a>
                    <a href="<?= e(url('torrents/admin')) ?>"><?= e(__('Torrent')) ?></a>
                    <a href="<?= e(url('comment/admin')) ?>"><?= e(__('Comment')) ?></a>
                    <a href="<?= e(url('news/view')) ?>"><?= e(__('News')) ?></a>
                    <a href="<?= e(url('tag/admin')) ?>"><?= e(__('Tags')) ?></a>
                    <a href="<?= e(url('forumcat/admin')) ?>"><?= e(__('Forum')) ?></a>
                </div>
            </div>

            <!-- Tracker -->
            <div class="menu-section">
                <div class="menu-header" onclick="toggleMenu(this)">
                    <span><i class="fa fa-server"></i> <?= e(__('Tracker')) ?></span>
                    <i class="fa fa-chevron-right arrow"></i>
                </div>
                <div class="menu-items">
                    <a href="<?= e(url('peers/admin')) ?>"><?= e(__('Peers')) ?></a>
                    <a href="<?= e(url('client/view/peers')) ?>"><?= e(__('Clients')) ?></a>
                    <a href="<?= e(url('snatch/admin')) ?>"><?= e(__('Snatch')) ?></a>
                    <a href="<?= e(url('task/clearshout')) ?>"><?= e(__('Shoutbox Clear')) ?></a>
                </div>
            </div>

            <!-- System -->
            <div class="menu-section">
                <div class="menu-header" onclick="toggleMenu(this)">
                    <span><i class="fa fa-cogs"></i> <?= e(__('System')) ?></span>
                    <i class="fa fa-chevron-right arrow"></i>
                </div>
                <div class="menu-items">
                    <a href="<?= e(url('log/view')) ?>"><?= e(__('Logs')) ?></a>
                    <a href="<?= e(url('message/admin')) ?>"><?= e(__('Messages')) ?></a>
                    <a href="<?= e(url('report/admin')) ?>"><?= e(__('Report')) ?></a>
                    <a href="<?= e(url('email/view')) ?>"><?= e(__('Email')) ?></a>
                    <a href="<?= e(url('stylesheet/admin')) ?>"><?= e(__('Stylesheets') ?: __('Theme')) ?></a>
                </div>
            </div>

            <!-- Sidebar blocks -->
            <div style="padding: 12px 10px 0;">
                <?php
                $blockDir = rtrim((string) THEME_PATH, '/\\') . '/default/block';
                foreach (['usersonline_block.php', 'newestmember_block.php', 'serverload_block.php'] as $block) {
                    $path = $blockDir . '/' . $block;
                    if (is_file($path)) {
                        require $path;
                    }
                }
                ?>
            </div>
        </div>
        <!-- === /Admin sidebar === -->

        <!-- === Admin content (opened here, closed in footer) === -->
        <div class="admin-content">