<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Front controller — every public request is rewritten here by .htaccess.
 *
 * Flow:
 *   1. Define BASEROOT (absolute project root on disk)
 *   2. Bootstrap the application (paths, config, session, helpers, Auth, …)
 *   3. Dispatch the URL to a page file via the router
 */

// =============================================================================
// 1. Project root
// =============================================================================

// Resolve absolute project root (normalises Windows \ vs /).
$baseRoot = realpath(__DIR__);

if ($baseRoot === false) {
    $baseRoot = __DIR__;
}

define('BASEROOT', $baseRoot);

// =============================================================================
// 2. Bootstrap
// =============================================================================

require BASEROOT . '/Backend/init.php';

// =============================================================================
// 3. Dispatch
// =============================================================================

// Match the request URL to a page and run it.
router_dispatch();