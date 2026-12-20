<?php

declare(strict_types=1);

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Global error / exception handling.
 *
 * Behaviour
 * ---------
 * • Fatal errors & uncaught exceptions
 *   → always logged
 *   → always show a red themed error page
 *   → when testing APP_TESTING = true, also print the full exception text
 *
 * • Non-fatal PHP errors (NOTICE, WARNING, DEPRECATED, …)
 *   → logged only when LOG_PHP_ERRORS is true
 *   → shown on screen when testing = true
 *   → never promoted to exceptions
 *
 * • PDOException → error_database.log
 *   Everything else → error_exceptions.log
 *
 * Log size control
 * ----------------
 * Exception / database logs are kept small:
 * if a log exceeds MAX_ERROR_LOG_BYTES the file is truncated
 * so the newest entry is always present.
 *
 * Colour convention (theme alerts)
 * --------------------------------
 * success → green | warning → yellow | info → blue | error → red
 */

// =============================================================================
// 1. Constants
// =============================================================================

/**
 * Maximum size (in bytes) for exception / database log files.
 * When exceeded the file is truncated before writing the new entry.
 * 256 KB is usually enough for the last few fatal errors.
 */
const MAX_ERROR_LOG_BYTES = 262144; // 256 KB

// =============================================================================
// 2. Register handlers
// =============================================================================

/**
 * Register global handlers. Call once from init/bootstrap.
 *
 * @param bool $testing true  → show details on screen
 *                      false → log only + generic red page
 */
function error_register_handlers(bool $testing = false): void
{
    // Remember testing mode for the rest of the request.
    $GLOBALS['MBITSY_ERROR_TESTING'] = $testing;

    error_reporting(E_ALL);

    // Never let PHP print errors itself — we control the output.
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');

    // PHP’s own error_log still points somewhere safe;
    // application logs are written by error_log_message().
    ini_set('error_log', LOG_PATH . '/error_php.log');

    set_exception_handler('error_handle_exception');
    set_error_handler('error_handle_php');
    register_shutdown_function('error_handle_shutdown');
}

// =============================================================================
// 3. Logging helpers
// =============================================================================

/**
 * Append a message to a log file under LOG_PATH.
 *
 * When $limitSize is true the file is truncated if it has grown
 * beyond MAX_ERROR_LOG_BYTES so the newest entry is always kept.
 *
 * @param string $message   Text to append
 * @param string $fileName  Log file name (basename only)
 * @param bool   $limitSize Truncate oversized files before writing
 */
function error_log_message(string $message, string $fileName = 'error_php.log', bool $limitSize = false): void
{
    $directory = LOG_PATH;

    // Ensure the log directory exists.
    if (!is_dir($directory) && !@mkdir($directory, 0770, true) && !is_dir($directory)) {
        error_log($message); // last-resort system log
        return;
    }

    $target = rtrim($directory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . basename($fileName);

    // Keep exception / database logs small.
    if ($limitSize && is_file($target) && filesize($target) > MAX_ERROR_LOG_BYTES) {
        @file_put_contents($target, '', LOCK_EX);
    }

    // Prefer writing to our file; fall back to the system log on failure.
    if (@error_log($message, 3, $target) === false) {
        error_log($message);
    }
}

/**
 * Log a Throwable.
 *
 * PDOException → error_database.log
 * everything else → error_exceptions.log
 *
 * Both files are size-limited so the last exception is always there.
 */
function error_log_throwable(Throwable $exception): void
{
    $file = $exception instanceof PDOException ? 'error_database.log' : 'error_exceptions.log';
    $type = $exception instanceof PDOException ? 'DATABASE' : 'APPLICATION';

    $message = sprintf(
        "[%s] [%s] %s\nFile: %s:%d\nTrace:\n%s\n\n",
        date('Y-m-d H:i:s'),
        $type,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    );

    error_log_message($message, $file, true);
}

// =============================================================================
// 4. PHP error handler (notices / warnings)
// =============================================================================

/**
 * PHP error handler.
 *
 * E_USER_ERROR / E_RECOVERABLE_ERROR → promoted to ErrorException (red page).
 * All other levels:
 *   → logged only when LOG_PHP_ERRORS is true
 *   → shown on screen when testing mode is on
 *   → never promoted to exceptions
 *
 * @return bool true = we handled it; false = let PHP continue
 */
function error_handle_php(int $number, string $message, string $file, int $line): bool
{
    // Respect @ suppression and current error_reporting level.
    if (!(error_reporting() & $number)) {
        return false;
    }

    // Promote hard errors to exceptions so they share the fatal path.
    if (in_array($number, [E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
        throw new ErrorException($message, 0, $number, $file, $line);
    }

    $levels = [
        E_NOTICE          => 'NOTICE',
        E_USER_NOTICE     => 'NOTICE',
        E_WARNING         => 'WARNING',
        E_USER_WARNING    => 'WARNING',
        E_DEPRECATED      => 'DEPRECATED',
        E_USER_DEPRECATED => 'DEPRECATED',
    ];
    $level = $levels[$number] ?? 'PHP ERROR';

    // Optional logging of non-fatal errors.
    if (defined('LOG_PHP_ERRORS') && LOG_PHP_ERRORS) {
        error_log_message(sprintf(
            "[%s] [%s] %s\nFile: %s:%d\n\n",
            date('Y-m-d H:i:s'),
            $level,
            $message,
            $file,
            $line
        ), 'error_php.log');
    }

    // Testing mode → show on screen.
    if (!empty($GLOBALS['MBITSY_ERROR_TESTING'])) {
        $text = sprintf('[%s] %s in %s on line %d', $level, $message, $file, $line);

        if (function_exists('alert')) {
            alert($text, 'error');
        } else {
            // Theme not available yet — plain HTML fallback.
            echo '<pre class="alert alert-info" style="background:#cce5ff;color:#004085;padding:10px;margin:10px 0;border:1px solid #b8daff;">'
               . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
               . '</pre>';
        }
    }

    return true;
}

// =============================================================================
// 5. Translation helper for error pages
// =============================================================================

/**
 * Emergency translation function for error pages.
 *
 * Uses the normal language system when available.
 * Falls back to the supplied text if it is not.
 */
function __error(string $text): string
{
    if (function_exists('__')) {
        try {
            $translated = __('ERROR_' . strtoupper(str_replace(' ', '_', $text)));

            if (is_string($translated) && $translated !== '') {
                return $translated;
            }
        } catch (Throwable) {
            // Language system failed; use fallback.
        }
    }

    return $text;
}

// =============================================================================
// 6. Exception / fatal handler
// =============================================================================

/**
 * Uncaught exception / converted fatal → log + red themed page.
 *
 * Guarded against recursion (e.g. theme itself throws while rendering).
 */
function error_handle_exception(Throwable $exception): void
{
    static $handling = false;

    // Already inside the handler — avoid infinite loops.
    if ($handling) {
        error_log_message(sprintf(__error('Recursive Exception'), (string) $exception));
        error_display_fallback();
        exit(1);
    }

    $handling = true;

    error_log_throwable($exception);
    http_response_code(500);

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
    }

    $isDb    = $exception instanceof PDOException;
    $title   = __error('Error');
    $message = $isDb
        ? __error('Database Error')
        : __error('Something Went Wrong');
    $hint    = $isDb ? 'DB' : 'APP';

    // Try the normal themed layout first.
    try {
        theme_header($title);
        block_begin($title);
        alert($message, 'error');

        echo '<p class="text-muted small">['
           . htmlspecialchars($hint, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
           . ']</p>';

        // Testing mode → dump the full exception text.
        if (!empty($GLOBALS['MBITSY_ERROR_TESTING'])) {
            echo '<pre class="alert alert-error" style="white-space:pre-wrap;">'
               . e((string) $exception)
               . '</pre>';
        }

        block_end();
        theme_footer();
        exit(1);
    } catch (Throwable $renderException) {
        // Theme failed while rendering the error page.
        error_log_message(sprintf(__('Error Page Rendering Failed'), (string) $renderException));
    }

    // Last resort: plain HTML.
    error_display_fallback();
    exit(1);
}

/**
 * Catch fatal errors that never reach the normal error handler.
 *
 * Runs at script shutdown; only acts on genuine fatals.
 */
function error_handle_shutdown(): void
{
    $last = error_get_last();

    if ($last === null) {
        return;
    }

    $fatalTypes = [
        E_ERROR,
        E_PARSE,
        E_CORE_ERROR,
        E_COMPILE_ERROR,
        E_USER_ERROR,
    ];

    // Ignore non-fatal leftover errors.
    if (!in_array($last['type'] ?? 0, $fatalTypes, true)) {
        return;
    }

    // Convert to ErrorException and reuse the main handler.
    $exception = new ErrorException(
        (string) $last['message'],
        0,
        (int) $last['type'],
        (string) $last['file'],
        (int) $last['line']
    );

    error_handle_exception($exception);
}

// =============================================================================
// 7. Plain HTML fallback
// =============================================================================

/**
 * Plain HTML fallback when the theme cannot render.
 *
 * Used when the exception handler itself fails, or when theme helpers
 * are not yet available.
 */
function error_display_fallback(): void
{
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
    }

    $title   = __error('Error');
    $message = __error('Something Went Wrong');

    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>'
       . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
       . '</title><h1>'
       . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
       . '</h1><p>'
       . htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
       . '</p></html>';
}