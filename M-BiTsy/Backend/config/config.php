<?php

declare(strict_types=1);

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Core environment constants.
 *
 * Loaded early from init.php (before settings cache).
 * Site behaviour settings live in the settings table / cache.php defaults —
 * this file is only connection details and fixed public URLs.
 *
 * Security note:
 *   Never commit real production passwords. Use a local override or
 *   environment-specific copy that is not in version control.
 */

// =============================================================================
// 1. Database connection
// =============================================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');
define('DB_NAME', 'your_database_name');
define('DB_CHAR', 'utf8mb4');

// =============================================================================
// 2. Public URL base
// =============================================================================
// Must stay a URL (http/https), never a filesystem path (C:\… or /var/…).

define('URLROOT', 'https://www.example.com'); // local example: http://localhost/M-BiTsy

// Announce endpoints used when building .torrent announce lists.
// Separate multiple trackers with commas if needed.
define('ANNOUNCELIST', URLROOT . '/announce.php');
define('PASSKEYURL',   URLROOT . '/announce.php?passkey=%s');