<?php

declare(strict_types=1);

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Application helper functions.
 *
 * Covers:
 *   - URL building & redirects
 *   - Flash messages
 *   - CSRF protection
 *   - Output escaping
 *   - Request / input helpers
 *   - Captcha (Cloudflare Turnstile)
 *   - Theme header / footer
 *   - UI blocks & alerts
 *   - Error page
 *   - Pagination
 *
 * Keep function signatures stable — they are used across the whole app.
 */

// =============================================================================
// 1. URL
// =============================================================================

/**
 * Build a full site URL from a relative path.
 *
 * Examples:
 *   url()                    → https://example.com
 *   url('authorise/login')   → https://example.com/authorise/login
 *   url('https://other.tld') → returned unchanged
 *
 * Absolute URLs and paths that already start with URLROOT are returned as-is.
 */
function url(string $path = ''): string
{
    // Already a full external URL.
    if ($path !== '' && (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))) {
        return $path;
    }

    $root = rtrim((string) URLROOT, '/');

    // Homepage.
    if ($path === '' || $path === '/') {
        return $root;
    }

    // Path already contains the site root — avoid doubling.
    if (str_starts_with($path, $root)) {
        return $path;
    }

    return $root . '/' . ltrim($path, '/');
}

// =============================================================================
// 2. Redirect
// =============================================================================

/**
 * Redirect to a path (via url()) and optionally set a one-time flash message.
 *
 * Always terminates the request (return type: never).
 *
 * @param string      $path    Relative path or full URL
 * @param string|null $message Optional flash message shown on the next page
 * @param string      $type    Flash type: success, warning, info, error, …
 */
function redirect(string $path = '', ?string $message = null, string $type = 'info'): never
{
    if ($message !== null && $message !== '') {
        flash_set($message, $type);
    }

    $target = url($path);

    // Preferred: HTTP 302 redirect.
    if (!headers_sent()) {
        header('Location: ' . $target, true, 302);
        exit;
    }

    // Fallback when output has already started (JS + meta refresh).
    $js = json_encode(
        $target,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
    );

    echo '<script>window.location.href=' . $js . ';</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . e($target) . '"></noscript>';
    exit;
}

// =============================================================================
// 3. Flash messages (one request only)
// =============================================================================
// Stored in $_SESSION['_flash'] and cleared after the first read.

/**
 * Store a one-time flash message for the next request.
 *
 * @param string $message Text to display
 * @param string $type    success | warning | info | error
 */
function flash_set(string $message, string $type = 'info'): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION['_flash'] = [
        'message' => $message,
        'type'    => strtolower(trim($type)),
    ];
}

/**
 * Read and clear the current flash message.
 *
 * @return array{message: string, type: string}|null
 */
function flash_get(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['_flash'])) {
        return null;
    }

    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);

    if (!is_array($flash)) {
        return null;
    }

    return [
        'message' => (string) ($flash['message'] ?? ''),
        'type'    => (string) ($flash['type'] ?? 'info'),
    ];
}

/**
 * Whether a flash message is currently waiting to be shown.
 */
function flash_has(): bool
{
    return session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['_flash']);
}

// =============================================================================
// 4. CSRF protection
// =============================================================================

/**
 * Return the current CSRF token, generating one if it does not exist yet.
 *
 * Calls error() if no session is active.
 */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        error(__('Session required for CSRF'), 'info');
    }

    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

/**
 * HTML hidden input for forms (name="_token").
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify the submitted CSRF token against the session value.
 *
 * Reads the POST field "_token". Uses hash_equals() to avoid timing attacks.
 * When CONFIG['CSRF_Token'] is empty the check is skipped.
 */
function csrf_verify(): bool
{
    if (empty(CONFIG['CSRF_Token'])) {
        return true;
    }

    $submitted = post('_token');
    $stored    = $_SESSION['_csrf_token'] ?? null;

    return is_string($submitted)
        && is_string($stored)
        && $submitted !== ''
        && hash_equals($stored, $submitted);
}

// =============================================================================
// 5. Output escaping
// =============================================================================

/**
 * Escape a value for safe HTML output.
 *
 * Non-scalar / non-Stringable values become an empty string.
 */
function e(mixed $value): string
{
    if ($value === null) {
        return '';
    }

    if (!is_scalar($value) && !($value instanceof Stringable)) {
        return '';
    }

    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// =============================================================================
// 6. Request helpers
// =============================================================================

/**
 * Whether the current request method is GET.
 */
function is_get(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'GET';
}

/**
 * Whether the current request method is POST.
 */
function is_post(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) === 'POST';
}

/**
 * Value from $_GET.
 */
function get(string $key, mixed $default = null): mixed
{
    return $_GET[$key] ?? $default;
}

/**
 * Value from $_REQUEST.
 * Prefer get() / post() in new code.
 */
function req(string $key, mixed $default = null): mixed
{
    return $_REQUEST[$key] ?? $default;
}

/**
 * Raw value from $_POST (no trimming, no type coercion).
 */
function post(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $default;
}

/**
 * Trimmed string from POST with HTML tags stripped.
 */
function input_string(string $key, string $default = ''): string
{
    if (!isset($_POST[$key])) {
        return $default;
    }

    return trim(strip_tags((string) $_POST[$key]));
}

/**
 * Integer from POST. Invalid or missing values return $default.
 */
function input_int(string $key, int $default = 0): int
{
    if (!isset($_POST[$key])) {
        return $default;
    }

    $value = filter_var($_POST[$key], FILTER_VALIDATE_INT);

    return $value === false ? $default : $value;
}

/**
 * Email from POST.
 *
 * Validates with filter_var(). On failure redirects with a warning flash
 * unless $allowEmpty is true and the field is empty.
 *
 * @param string $key            POST field name
 * @param string $redirectOnFail Path passed to redirect() on invalid email
 * @param bool   $allowEmpty     Allow empty string without redirect
 */
function input_email(
    string $key = 'email',
    string $redirectOnFail = 'home',
    bool $allowEmpty = false
): string {
    $email = input_string($key);

    if ($email === '' && $allowEmpty) {
        return '';
    }

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        redirect($redirectOnFail, __('Invalid Email Address'), 'info');
    }

    return $email;
}

/**
 * Comma-separated list of positive integer IDs from a POST array (or CSV string).
 *
 * Useful for bulk actions / checkboxes named like ids[].
 * Zero and empty values are removed.
 *
 * @return string e.g. "1,5,12" or "" when nothing valid was submitted
 */
function input_multi_ids(string $key): string
{
    $raw = $_POST[$key] ?? null;

    if ($raw === null || $raw === '') {
        return '';
    }

    if (is_array($raw)) {
        $ids = array_map(static fn ($v): int => (int) $v, $raw);
    } else {
        $ids = array_map(static fn ($v): int => (int) $v, explode(',', (string) $raw));
    }

    $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));

    return implode(',', $ids);
}

// =============================================================================
// 7. Captcha (Cloudflare Turnstile)
// =============================================================================

/**
 * Verify a Cloudflare Turnstile response.
 *
 * When CONFIG['CAPTCHA_ON'] is empty/false, verification is skipped.
 * On failure this function redirects with a warning flash (never returns false).
 *
 * @param mixed $captcha Value of the Turnstile response field
 */
function captcha_response(mixed $captcha): bool
{
    // Captcha disabled in config.
    if (empty(CONFIG['CAPTCHA_ON'])) {
        return true;
    }

    if ($captcha === null || $captcha === '' || $captcha === false) {
        redirect('authorise/login', __('Captcha Failed'), 'info');
    }

    $secretKey = (string) (CONFIG['CAPTCHA_SECRET'] ?? '');
    $ip        = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    if ($secretKey === '') {
        redirect('authorise/login', __('Key missing'), 'info');
    }

    if (!function_exists('curl_init')) {
        redirect('authorise/login', __('Verification error: Curl'), 'info');
    }

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'secret'   => $secretKey,
            'response' => (string) $captcha,
            'remoteip' => $ip,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        redirect('authorise/login', __('Verification Error') . ': ' . $error, 'info');
    }

    curl_close($ch);

    $data = json_decode((string) $response);

    if (!is_object($data) || ($data->success ?? false) !== true) {
        redirect('authorise/login', __('Verification Failed'), 'info');
    }

    return true;
}

/**
 * HTML widget for Cloudflare Turnstile.
 *
 * Returns an empty string when captcha is disabled or the site key is missing.
 */
function captcha_html(): string
{
    if (empty(CONFIG['CAPTCHA_ON'])) {
        return '';
    }

    $siteKey = e((string) (CONFIG['CAPTCHA_KEY'] ?? ''));

    if ($siteKey === '') {
        return '';
    }

    return '<div class="text-center">'
         . '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>'
         . '<div class="cf-turnstile" data-sitekey="' . $siteKey . '"></div>'
         . '</div>';
}

// =============================================================================
// 8. Theme (public site)
// =============================================================================
// Resolution order:
//   1. $_SESSION['stylesheet']
//   2. CONFIG['DEFAULTTHEME']
//   3. "default"
//
// Theme files live under: THEME_PATH/{name}/header.php, footer.php, …

/**
 * Open the HTML document and main layout (theme header.php).
 *
 * Sets $GLOBALS['page_title'] for the theme to use.
 */
function theme_header(?string $title = null): void
{
    $GLOBALS['page_title'] = $title ?? (string) (CONFIG['SITENAME'] ?? __('Site'));

    $theme = $_SESSION['stylesheet'] ?? CONFIG['DEFAULTTHEME'] ?? 'default';
    require THEME_PATH . '/' . $theme . '/header.php';
}

/**
 * Close the layout and output footer scripts (theme footer.php).
 */
function theme_footer(): void
{
    $theme = $_SESSION['stylesheet'] ?? CONFIG['DEFAULTTHEME'] ?? 'default';
    require THEME_PATH . '/' . $theme . '/footer.php';
}

// =============================================================================
// 9. Theme (admin control panel)
// =============================================================================
// Admin pages use fixed files under page/admin/, not the public theme system.

/**
 * Admin control panel header.
 */
function theme_admin_header(string $title = 'Admin CP'): void
{
    $GLOBALS['page_title'] = $title;
    require BASEROOT . '/page/admin/admin_header.php';
}

/**
 * Admin control panel footer.
 */
function theme_admin_footer(): void
{
    require BASEROOT . '/page/admin/admin_footer.php';
}

/**
 * Admin side panel / navigation block.
 */
function theme_admin_panel(): void
{
    require BASEROOT . '/page/admin/admin_panel.php';
}

// =============================================================================
// 10. UI blocks / cards
// =============================================================================

/**
 * Open a themed content block with optional caption.
 *
 * @param string $caption Heading text
 * @param int    $padding Bootstrap-style padding level (p-0 … p-5)
 */
function block_begin(string $caption = '-', int $padding = 3): void
{
    $padding = max(0, min(5, $padding));

    echo '<div class="tt_block rounded">'
       . '<div class="tt_blockhead text-center">' . stripcslashes($caption) . '</div>'
       . '<div class="p-' . $padding . '">';
}

/**
 * Close a block opened with block_begin().
 */
function block_end(): void
{
    echo '</div></div>';
}

// =============================================================================
// 11. Alerts
// =============================================================================
// CSS classes used:
//   success → green   (action succeeded)
//   info    → blue    (bad input / soft failure)
//   warning → yellow  (notices)
//   error   → red     (system errors, 404, exceptions)

/**
 * Output an alert box.
 *
 * @param string $message Text to display (escaped)
 * @param string $type    CSS type: success | warning | info | error
 */
function alert(string $message, string $type = 'info'): void
{
    $type = strtolower(trim($type));
    echo '<div class="alert alert-' . e($type) . '">' . e($message) . '</div>';
}

/**
 * Show a one-time flash message from a previous redirect, then clear it.
 *
 * Call once after theme_header() on normal pages.
 */
function render_flash(): void
{
    $flash = flash_get();

    if ($flash === null || !is_array($flash)) {
        return;
    }

    $message = (string) ($flash['message'] ?? '');
    $type    = (string) ($flash['type'] ?? 'info');

    if ($message === '') {
        return;
    }

    alert($message, $type);
}

// =============================================================================
// 12. System error page
// =============================================================================

/**
 * Show a themed (or plain) message page and stop execution.
 *
 * @param string       $text    Message to display
 * @param int|string   $type    HTTP status code or alert type
 */
function error(string $text, int|string $type = 500): never
{
    // Determine HTTP status and alert type.
    if (is_int($type)) {
        $code  = $type;
        $alert = 'error';
    } elseif (in_array($type, ['success', 'info', 'warning', 'error'], true)) {
        $code  = 200;
        $alert = $type;
    } else {
        $code  = 500;
        $alert = 'error';
    }

    http_response_code($code);

    $title = match ($code) {
        404     => __('Page Not Found'),
        401     => __('Authentication Required'),
        403     => __('Access Denied'),
        400     => __('Bad Request'),
        default => __('Error'),
    };

    try {
        theme_header($title);
        alert($text, $alert);
        echo '<p class="text-center">'
           . '<a href="' . e(url()) . '">'
           . e(__('Return to homepage'))
           . '</a></p>';

        theme_footer();
        exit;
    } catch (Throwable) {
        // Fall through to plain HTML.
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
    }

    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>'
       . e($title)
       . '</title><h1>'
       . e($title)
       . '</h1><p>'
       . e($text)
       . '</p><p><a href="'
       . e((string) (defined('URLROOT') ? URLROOT : '/'))
       . '">'
       . e(__('Home'))
       . '</a></p></html>';

    exit;
}

// =============================================================================
// 13. Pagination
// =============================================================================

/**
 * Build pagination HTML and the matching SQL LIMIT clause.
 *
 * @param int    $rowsperpage  Rows per page
 * @param int    $countresult  Total number of rows
 * @param string $url          Base URL already containing "?" or "&" as needed
 *                             (page=N is appended)
 *
 * @return array{0: string, 1: string} [html, "LIMIT offset, count"]
 */
function pagination(int $rowsperpage, int $countresult, string $url): array
{
    $rowsperpage = max(1, $rowsperpage);
    $countresult = max(0, $countresult);
    $pagetotal   = max(1, (int) ceil($countresult / $rowsperpage));

    // Current page from query string (supports "last").
    $raw = trim((string) ($_GET['page'] ?? '0'));

    if ($raw === 'last') {
        $page = $pagetotal;
    } elseif ((int) $raw > 0) {
        $page = (int) $raw;
    } else {
        $page = 1;
    }

    $page = max(1, min($page, $pagetotal));

    $offset = ($page - 1) * $rowsperpage;
    $limit  = "LIMIT {$offset}, {$rowsperpage}";

    // Sliding window of visible page numbers.
    $adjacents = 3;

    if ($pagetotal <= (1 + ($adjacents * 2))) {
        $start = 1;
        $end   = $pagetotal;
    } elseif (($page - $adjacents) > 1) {
        if (($page + $adjacents) < $pagetotal) {
            $start = $page - $adjacents;
            $end   = $page + $adjacents;
        } else {
            $start = max(1, $pagetotal - (1 + ($adjacents * 2)));
            $end   = $pagetotal;
        }
    } else {
        $start = 1;
        $end   = min($pagetotal, 1 + ($adjacents * 2));
    }

    $html = '';

    if ($pagetotal > 1) {
        $html .= '<ul class="pagination">';

        // First / Previous
        if ($page <= 1) {
            $html .= '<li class="disabled"><span>&lt;&lt;</span></li>';
            $html .= '<li class="disabled"><span>&lt;</span></li>';
        } else {
            $html .= '<li><a href="' . e($url . 'page=1') . '">&lt;&lt;</a></li>';
            $html .= '<li><a href="' . e($url . 'page=' . ($page - 1)) . '">&lt;</a></li>';
        }

        // Page numbers
        for ($i = $start; $i <= $end; $i++) {
            if ($i === $page) {
                $html .= '<li class="active"><span>' . $i . '</span></li>';
            } else {
                $html .= '<li><a href="' . e($url . 'page=' . $i) . '">' . $i . '</a></li>';
            }
        }

        // Next / Last
        if ($page >= $pagetotal) {
            $html .= '<li class="disabled"><span>&gt;</span></li>';
            $html .= '<li class="disabled"><span>&gt;&gt;</span></li>';
        } else {
            $html .= '<li><a href="' . e($url . 'page=' . ($page + 1)) . '">&gt;</a></li>';
            $html .= '<li><a href="' . e($url . 'page=' . $pagetotal) . '">&gt;&gt;</a></li>';
        }

        $html .= '</ul>';
    }

    return [$html, $limit];
}