<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Application bootstrap.
 *
 * Load order (do not rearrange without care):
 *   1. Paths          — disk constants, RUNAPP guard
 *   2. Error handlers — catch failures from this point on
 *   3. Autoloader     — Backend\Libs\* classes
 *   4. Config         — database + site settings
 *   5. Session        — timezone + secure cookie session
 *   6. Language       — translations
 *   7. Style / theme  — UI helpers
 *   8. Helpers        — url, redirect, csrf, bbcode, tracker, …
 *   9. Router         — URL → page file
 *  10. Auth           — identify visitor (session / remember-me)
 *
 * Called once from index.php after BASEROOT is defined.
 */

// =============================================================================
// 1. Disk paths (LOG_PATH, THEME_PATH, …)
// =============================================================================
// Required before error logging so LOG_PATH exists.

require_once BASEROOT . '/Backend/paths.php';

// =============================================================================
// 2. Error / exception handlers
// =============================================================================

require_once BASEROOT . '/Backend/functions/error_functions.php';

/**
 * When true, exceptions and fatal errors are shown on screen
 * with full detail on the red error page.
 * Set false on production.
 */
define('APP_TESTING', false);

/**
 * When true, non-fatal PHP errors (NOTICE, WARNING, DEPRECATED, …)
 * are written to error_php.log.
 */
define('LOG_PHP_ERRORS', false);

error_register_handlers(APP_TESTING);

// =============================================================================
// 3. Class autoloader
// =============================================================================
// Backend\Libs\Auth → BASEROOT/Backend/Libs/Auth.php

spl_autoload_register(static function (string $className): void {
    // Only handle our namespace.
    if (!str_starts_with($className, 'Backend\\')) {
        return;
    }

    $filename = BASEROOT . '/' . str_replace('\\', '/', $className) . '.php';

    if (is_file($filename)) {
        require_once $filename;
    }
});

// =============================================================================
// 4. Database credentials + site CONFIG
// =============================================================================

require_once BASEROOT . '/Backend/config/config.php';

// Load (and cache) site settings from the database.
$settingsCache = BASEROOT . '/Backend/config/cache.php';
$config = \Backend\Libs\DB::loadSettings($settingsCache);
define('CONFIG', $config);

// =============================================================================
// 5. Timezone + PHP session
// =============================================================================

// Site-wide default timezone (individual users may override later).
$timezone = CONFIG['TIMEZONE'] ?? 'Europe/London';

if (is_string($timezone) && $timezone !== '') {
    date_default_timezone_set($timezone);
} else {
    date_default_timezone_set('Europe/London');
}

// Start a secure session if one is not already active.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('MBITSYSESSID');

    // HTTPS detection for the secure cookie flag.
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);

    session_start([
        'cookie_httponly' => true,   // not readable by JavaScript
        'cookie_samesite' => 'Lax',  // basic CSRF protection
        'cookie_secure'   => $secure,
        'use_strict_mode' => true,   // reject uninitialized session IDs
    ]);
}

// =============================================================================
// 6. Language
// =============================================================================
// Resolution: $_SESSION['language'] → CONFIG['DEFAULTLANG'] → english

require_once BASEROOT . '/Backend/functions/language_functions.php';
load_language();

// =============================================================================
// 7. Application helpers (Theme / UI helpers)
// =============================================================================
// Resolution: $_SESSION['stylesheet'] → CONFIG['DEFAULTTHEME'] → default

require_once BASEROOT . '/Backend/functions/helper_functions.php';

// =============================================================================
// 8. Shared helpers
// =============================================================================

require_once BASEROOT . '/Backend/functions/tracker_functions.php';
require_once BASEROOT . '/Backend/functions/bbcode_functions.php';

// =============================================================================
// 9. Router (URL → page file)
// =============================================================================

require_once BASEROOT . '/Backend/functions/router_functions.php';

// =============================================================================
// 10. Identify the visitor
// =============================================================================
// Loads the current user from session or remember-me cookie.

\Backend\Libs\Auth::user(true);