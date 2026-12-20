<?php

declare(strict_types=1);

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * File-based router.
 *
 * URL → file mapping examples:
 *   /                    → page/home.php
 *   /authorise/login     → page/authorise/login.php
 *   /account/view/3      → page/account/view.php  + router_param(0) = "3"
 *   /account-signup      → page/account/signup.php (single hyphenated segment)
 *
 * Search base: BASEROOT/page
 * Leftover URL segments are stored in $GLOBALS['params']
 * and read with router_param(0), router_param(1), …
 */

// =============================================================================
// 1. Dispatch
// =============================================================================

/**
 * Dispatch the current request.
 *
 * Called from the front controller (index.php) after bootstrap.
 * Resolves the page file, sets $GLOBALS['params'], then requires the file.
 * Sends a 404 error page when no matching file is found.
 */
function router_dispatch(): void
{
    $segments = router_get_url();

    // Single hyphenated segment: account-signup → account/signup
    if (count($segments) === 1 && str_contains($segments[0], '-')) {
        $segments = explode('-', $segments[0]);
        $segments = array_values(array_filter(
            array_map('router_sanitize', $segments),
            static fn (string $s): bool => $s !== ''
        ));
    }

    // Empty URL → home
    if ($segments === []) {
        $segments = ['home'];
    }

    $params = [];
    $file   = router_resolve_file($segments, $params);

    if ($file === null) {
        error(__('No route found'), 404);
    }

    $GLOBALS['params'] = $params;

    require $file;
}

// =============================================================================
// 2. Resolve file from segments
// =============================================================================

/**
 * Walk URL segments and find the first matching .php file.
 *
 * Anything left after the matched file becomes $params.
 *
 * Example:
 *   segments = ['account', 'view', '3']
 *   file     = …/page/account/view.php
 *   params   = ['3']
 *
 * @param list<string> $segments URL segments (already sanitised preferred)
 * @param list<string> $params   Filled with leftover segments
 * @return string|null           Absolute path to the page file, or null
 */
function router_resolve_file(array $segments, array &$params): ?string
{
    $base = rtrim((string) BASEROOT, "/\\") . '/page';

    if (!is_dir($base)) {
        return null;
    }

    $left  = array_values($segments);
    $built = [];

    while ($left !== []) {
        $part = router_sanitize((string) $left[0]);

        if ($part === '') {
            array_shift($left);
            continue;
        }

        // Reject attempts to climb out of the page tree.
        if ($part === '.' || $part === '..') {
            return null;
        }

        $built[] = $part;
        array_shift($left);

        $candidate = $base . '/' . implode('/', $built) . '.php';

        if (is_file($candidate) && router_is_under_base($candidate, $base)) {
            $params = array_values(array_map('strval', $left));
            return $candidate;
        }
    }

    // Folder index: …/account/view/index.php
    if ($built !== []) {
        $index = $base . '/' . implode('/', $built) . '/index.php';

        if (is_file($index) && router_is_under_base($index, $base)) {
            $params = array_values(array_map('strval', $left));
            return $index;
        }
    }

    return null;
}

/**
 * Ensure a resolved path stays under the page base directory.
 *
 * Uses realpath() so symlink / ../ tricks cannot escape the tree.
 */
function router_is_under_base(string $path, string $base): bool
{
    $realFile = realpath($path);
    $realBase = realpath($base);

    if ($realFile === false || $realBase === false) {
        return false;
    }

    $realBase = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

    return str_starts_with($realFile, $realBase);
}

// =============================================================================
// 3. URL parsing
// =============================================================================

/**
 * Read ?url= from the front-controller rewrite and split into segments.
 *
 * @return list<string>
 */
function router_get_url(): array
{
    if (empty($_GET['url']) || !is_string($_GET['url'])) {
        return [];
    }

    $url = trim($_GET['url']);
    $url = rawurldecode($url);
    $url = str_replace('\\', '/', $url);
    $url = trim($url, '/');

    // Strip null bytes and control characters.
    $url = preg_replace('/[\x00-\x1F\x7F]/', '', $url) ?? '';

    if ($url === '') {
        return [];
    }

    return array_values(array_filter(
        explode('/', $url),
        static fn (string $part): bool => $part !== ''
    ));
}

/**
 * Keep only safe path characters and force lowercase.
 */
function router_sanitize(string $value): string
{
    $value = preg_replace('/[^a-z0-9_-]/i', '', $value) ?? '';

    return strtolower($value);
}

// =============================================================================
// 4. Route parameters
// =============================================================================

/**
 * Read a leftover URL segment by index.
 *
 * router_param(0) is the first segment after the matched file.
 *
 * @param int   $index   Zero-based index
 * @param mixed $default Value when the segment does not exist
 */
function router_param(int $index, mixed $default = null): mixed
{
    $params = $GLOBALS['params'] ?? [];

    if (!is_array($params)) {
        return $default;
    }

    return $params[$index] ?? $default;
}