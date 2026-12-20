<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Application path constants and request guard.
 *
 * - RUNAPP must be defined before any Backend function file runs
 *   (each function file checks: defined('RUNAPP') or exit).
 * - Storage paths are disk locations only — never output them in HTML.
 * - Public URLs should be built with url() / URLROOT, not these constants.
 *
 * Loaded first from init.php so LOG_PATH exists before error handlers start.
 */

// =============================================================================
// 1. Request guard
// =============================================================================

// Allow Backend files to run only when bootstrapped via index.php.
define('RUNAPP', true);

// =============================================================================
// 2. Storage / resource directories (absolute disk paths)
// =============================================================================

define('ATTACHMENT_PATH', BASEROOT . '/storage/attachments');
define('AVATAR_PATH',     BASEROOT . '/storage/avatars');
define('CACHE_PATH',      BASEROOT . '/storage/cache');
define('IMAGE_PATH',      BASEROOT . '/storage/images');
define('LANG_PATH',       BASEROOT . '/storage/language');
define('LOG_PATH',        BASEROOT . '/storage/logs');
define('NFOS_PATH',       BASEROOT . '/storage/nfos');
define('THEME_PATH',      BASEROOT . '/storage/theme');
define('TORRENT_PATH',    BASEROOT . '/storage/torrents');
define('TMDB_PATH',       BASEROOT . '/storage/tmdb');