<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Logs the current user out.
 *
 * Destroys authentication cookies and redirects to the homepage.
 */

use Backend\Libs\Auth;

// ------------------------------------------------------------------
// Clear authentication cookies / tokens
// ------------------------------------------------------------------
Auth::destroyCookies();

// Ensure a session exists so flash messages work after redirect
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

redirect('home', __('Loggedout'), 'success');