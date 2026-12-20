<?php

declare(strict_types=1);

namespace Backend\Libs;

use Backend\Libs\Helpers\BansHelper;
use Backend\Libs\Helpers\CleanupHelper;
use PDO;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Authentication bootstrap.
 *
 * Public API:
 *   Auth::user()           current user object (member or guest)
 *   Auth::id()             user id (0 for guests)
 *   Auth::check()          true when logged in
 *   Auth::isStaff()        true when staff
 *   Auth::guestCount()     active guest rows
 *   Auth::loginUser()      establish session (+ optional remember cookie)
 *   Auth::destroyCookies() full logout
 *
 * Called once from init.php via Auth::user(true).
 */
class Auth
{
    /** Cached user object for this request (null until load()). */
    private static ?object $user = null;

    /** Whether load() has already run this request. */
    private static bool $checked = false;

    /** Guest presence TTL in seconds (5 minutes). */
    private const GUEST_TTL = 300;

    // =========================================================================
    // 1. Public API
    // =========================================================================

    /**
     * Current user object (member or guest).
     *
     * @param bool $autoclean Run CleanupHelper::autoClean() after load
     */
    public static function user(bool $autoclean = false): object
    {
        if (!self::$checked) {
            self::$checked = true;
            self::load($autoclean);
        }

        return self::$user ?? self::guestObject();
    }

    /**
     * Current user id (0 for guests).
     */
    public static function id(): int
    {
        return (int) (self::user()->id ?? 0);
    }

    /**
     * Whether the visitor is logged in.
     */
    public static function check(): bool
    {
        return !empty(self::user()->loggedin);
    }

    /**
     * Whether the visitor is staff.
     */
    public static function isStaff(): bool
    {
        return !empty(self::user()->isStaff);
    }

    /**
     * Number of active guest rows (stale rows are pruned first).
     */
    public static function guestCount(): int
    {
        $cutoff = time() - self::GUEST_TTL;
        DB::run('DELETE FROM guests WHERE time < ?', [$cutoff]);

        return (int) DB::run('SELECT COUNT(*) FROM guests')->fetchColumn();
    }

    // =========================================================================
    // 2. Load (session → remember-me → guest)
    // =========================================================================

    /**
     * Resolve the visitor once per request.
     *
     * Order: IP ban → session member → remember-me cookie → guest,
     * then site-closed / members-only checks and presence tracking.
     */
    private static function load(bool $autoclean = false): void
    {
        self::ipBanned();

        $id     = (int) ($_SESSION['id'] ?? 0);
        $logged = !empty($_SESSION['loggedin']);

        if ($id > 0 && $logged) {
            $row = self::fetchMember($id);

            if ($row !== null) {
                self::hydrate($row);
            } else {
                // Stale session — treat as guest.
                self::clearSessionFlags();
                self::setGuest();
            }
        } else {
            self::attemptRememberMeLogin();
        }

        if (self::$user === null) {
            self::setGuest();
        }

        self::isClosed((int) (self::$user->class ?? 0));
        self::trackPresence();
        self::enforceMembersOnly();

        if ($autoclean) {
            CleanupHelper::autoClean();
        }
    }

    /**
     * Enforce Members Only mode (optional redirect for guests).
     */
    private static function enforceMembersOnly(): void
    {
        if (empty(CONFIG['MEMBERSONLY']) || self::check() || empty(CONFIG['MEMBERSONLY_REDIRECT'])) {
            return;
        }

        $ignoremembersonly = [
            'authorise/login',
            'authorise/logout',
            'authorise/signup',
            'authorise/signupemail',
            'authorise/takelogin',
            'authorise/takesignup',
            'contact/view',
            'contact/submit',
            'recover/view',
            'recover/confirm',
            'recover/submit',
            'recover/confirmok',
        ];

        // Allow certain public pages (login, signup, …).
        if (!empty($_GET['url']) && in_array($_GET['url'], $ignoremembersonly ?? [], true)) {
            return;
        }

        header('Location: ' . rtrim(URLROOT, '/') . '/authorise/login');
        exit;
    }

    /**
     * Fetch an enabled, confirmed member and attach group + permissions.
     */
    private static function fetchMember(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }

        $row = DB::run(
            "SELECT * FROM users
             WHERE id = ? AND enabled = 'yes' AND status = 'confirmed'
             LIMIT 1",
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($row) && $row !== [] ? self::attachGroupAndPermissions($row) : null;
    }

    /**
     * Merge group + permission rows onto the user row.
     *
     * Later keys win: permissions → group → user.
     */
    private static function attachGroupAndPermissions(array $row): array
    {
        $class = (int) ($row['class'] ?? 0);

        $group = DB::run(
            'SELECT level, Color, staff_page, staff_public, staff_sort, maxslots, permission_id
             FROM `groups`
             WHERE group_id = ?
             LIMIT 1',
            [$class]
        )->fetch(PDO::FETCH_ASSOC) ?: [];

        $permId = (int) ($group['permission_id'] ?? 0);
        $perm   = [];

        if ($permId > 0) {
            $perm = DB::run(
                'SELECT * FROM permissions WHERE permission_id = ? LIMIT 1',
                [$permId]
            )->fetch(PDO::FETCH_ASSOC) ?: [];
        }

        return array_merge($perm, $group, $row, [
            'group_permission_id' => $permId,
        ]);
    }

    /**
     * Try the “remember me” cookie when there is no active session.
     *
     * Cookie format: {userId}:{hmac}
     * HMAC = hash_hmac('sha256', userId|passkey, SITE_SECRET)
     */
    private static function attemptRememberMeLogin(): void
    {
        $cookie = (string) ($_COOKIE['remember'] ?? '');

        if ($cookie === '' || !str_contains($cookie, ':') || empty(CONFIG['SITE_SECRET'])) {
            self::setGuest();
            return;
        }

        [$idPart, $hmac] = explode(':', $cookie, 2);
        $id = (int) $idPart;

        if ($id < 1 || strlen($hmac) !== 64) {
            self::setGuest();
            return;
        }

        $row = self::fetchMember($id);

        if ($row === null || empty($row['passkey'])) {
            self::forgetRememberCookie();
            self::setGuest();
            return;
        }

        $expected = hash_hmac('sha256', $id . '|' . $row['passkey'], (string) CONFIG['SITE_SECRET']);

        if (!hash_equals($expected, $hmac)) {
            self::forgetRememberCookie();
            self::setGuest();
            return;
        }

        self::hydrate($row);
        self::updateLastAccess($id);
    }

    /**
     * Build the request-scoped user object and sync session values.
     */
    private static function hydrate(array $row): void
    {
        // Never keep secrets in the in-memory object.
        unset($row['password'], $row['secret']);

        $row['id']       = (int) ($row['id'] ?? 0);
        $row['class']    = (int) ($row['class'] ?? 0);
        $row['loggedin'] = true;

        $stylesheet = $row['stylesheet'] ?: (CONFIG['DEFAULTTHEME'] ?? 'default');
        $language   = $row['language']   ?: (CONFIG['DEFAULTLANG'] ?? 'english');
        $tzoffset   = (int) ($row['tzoffset'] ?? 0);

        $row['stylesheet'] = $stylesheet;
        $row['language']   = $language;
        $row['tzoffset']   = $tzoffset;

        $staffLevels = ['Moderator', 'Super Moderator', 'Administrator'];
        $row['isStaff'] = in_array($row['level'] ?? '', $staffLevels, true);

        // Keep session in sync for the rest of the request / next page.
        $_SESSION['id']         = $row['id'];
        $_SESSION['class']      = $row['class'];
        $_SESSION['loggedin']   = true;
        $_SESSION['username']   = (string) ($row['username'] ?? '');
        $_SESSION['stylesheet'] = $stylesheet;
        $_SESSION['language']   = $language;
        $_SESSION['tzoffset']   = $tzoffset;

        self::$user = (object) $row;
    }

    /**
     * Switch the current request to a guest context.
     */
    private static function setGuest(): void
    {
        $_SESSION['id']       = 0;
        $_SESSION['class']    = 0;
        $_SESSION['loggedin'] = false;

        // Preserve theme / language / timezone preferences when present.
        $_SESSION['stylesheet'] ??= CONFIG['DEFAULTTHEME'] ?? 'default';
        $_SESSION['language']   ??= CONFIG['DEFAULTLANG'] ?? 'english';
        $_SESSION['tzoffset']   ??= 0;

        self::$user = self::guestObject();
    }

    /**
     * Default guest permission object.
     */
    private static function guestObject(): object
    {
        return (object) [
            'id'              => 0,
            'class'           => 0,
            'loggedin'        => false,
            'isStaff'         => false,
            'username'        => '',
            'stylesheet'      => $_SESSION['stylesheet'] ?? CONFIG['DEFAULTTHEME'] ?? 'default',
            'language'        => $_SESSION['language']   ?? CONFIG['DEFAULTLANG'] ?? 'english',
            'tzoffset'        => (int) ($_SESSION['tzoffset'] ?? 0),
            'view_torrents'   => 'yes',
            'edit_torrents'   => 'no',
            'delete_torrents' => 'no',
            'view_users'      => 'yes',
            'edit_users'      => 'no',
            'delete_users'    => 'no',
            'view_news'       => 'yes',
            'edit_news'       => 'no',
            'delete_news'     => 'no',
            'view_forum'      => 'yes',
            'edit_forum'      => 'no',
            'delete_forum'    => 'no',
            'can_upload'      => 'no',
            'can_download'    => 'yes',
            'control_panel'   => 'no',
        ];
    }

    /**
     * Clear login-related session flags without wiping preferences.
     */
    private static function clearSessionFlags(): void
    {
        $_SESSION['id']       = 0;
        $_SESSION['loggedin'] = false;
        $_SESSION['class']    = 0;
    }

    // =========================================================================
    // 3. Guest presence
    // =========================================================================

    /**
     * Track or remove the visitor in the guests table.
     *
     * Members are removed from guests; guests are upserted and stale rows pruned.
     */
    private static function trackPresence(): void
    {
        $ip = Ip::getIP();

        if ($ip === '') {
            return;
        }

        if (!empty(self::$user->loggedin)) {
            DB::run('DELETE FROM guests WHERE ip = ?', [$ip]);
            return;
        }

        $now = time();

        DB::run(
            'INSERT INTO guests (ip, time) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE time = VALUES(time)',
            [$ip, $now]
        );

        DB::run('DELETE FROM guests WHERE time < ?', [$now - self::GUEST_TTL]);
    }

    // =========================================================================
    // 4. Login / logout
    // =========================================================================

    /**
     * Establish a logged-in session for the given user row.
     *
     * @param array $userRow Must contain at least id (and preferably passkey)
     * @param int   $days    Remember-me lifetime in days (0 = session only)
     */
    public static function loginUser(array $userRow, int $days = 0): void
    {
        $id = (int) ($userRow['id'] ?? 0);

        if ($id < 1) {
            return;
        }

        // Ensure the member has a passkey (needed for announce + remember cookie).
        if (empty($userRow['passkey'])) {
            $passkey = bin2hex(random_bytes(16));
            DB::run('UPDATE users SET passkey = ? WHERE id = ?', [$passkey, $id]);
            $userRow['passkey'] = $passkey;
        }

        $full = self::fetchMember($id);

        if ($full === null) {
            self::setGuest();
            return;
        }

        // Member is no longer a guest.
        $ip = Ip::getIP();

        if ($ip !== '') {
            DB::run('DELETE FROM guests WHERE ip = ?', [$ip]);
        }

        self::hydrate($full);
        self::$checked = true;
        self::updateLastAccess($id);

        if ($days > 0 && !empty($full['passkey'])) {
            self::createRememberCookie($id, (string) $full['passkey'], $days);
        }
    }

    /**
     * Create the “remember me” cookie.
     */
    public static function createRememberCookie(int $userId, string $passkey, int $days = 30): void
    {
        if (empty(CONFIG['SITE_SECRET']) || $userId < 1 || $passkey === '') {
            return;
        }

        $hmac   = hash_hmac('sha256', $userId . '|' . $passkey, (string) CONFIG['SITE_SECRET']);
        $secure = self::cookieSecure();

        setcookie('remember', $userId . ':' . $hmac, [
            'expires'  => time() + (max(1, $days) * 86400),
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * Expire the “remember me” cookie.
     */
    private static function forgetRememberCookie(): void
    {
        setcookie('remember', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => self::cookieSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     * Full logout: clear cookies, destroy session, reset static state.
     */
    public static function destroyCookies(): void
    {
        self::forgetRememberCookie();

        // Legacy cookies (older login code).
        foreach (['id', 'password'] as $name) {
            setcookie($name, '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'secure'   => self::cookieSecure(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        self::$user    = null;
        self::$checked = false;
    }

    /**
     * Update last_access / ip / page for a member.
     */
    private static function updateLastAccess(int $userId): void
    {
        if ($userId < 1) {
            return;
        }

        DB::run(
            'UPDATE users SET last_access = ?, ip = ?, page = ? WHERE id = ?',
            [
                date('Y-m-d H:i:s') ?? date('Y-m-d H:i:s'),
                Ip::getIP(),
                (string) ($_SERVER['REQUEST_URI'] ?? ''),
                $userId,
            ]
        );
    }

    /**
     * Whether cookies should be marked Secure (HTTPS).
     */
    private static function cookieSecure(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);
    }

    // =========================================================================
    // 5. Guards (IP ban / site offline)
    // =========================================================================

    /**
     * Block banned IPs with a themed warning page.
     */
    public static function ipBanned(): void
    {
        $ip = Ip::getIP();

        if (!BansHelper::isIpBanned($ip)) {
            return;
        }

        $msg = function_exists('__') ? __('IP banned') : 'IP banned';

        if (function_exists('theme_header') && function_exists('theme_footer')) {
            theme_header(__('Closed'));
            alert($msg, 'warning');
            theme_footer();
        } else {
            echo '<div class="alert alert-warning"><center>' . e($msg) . '</center></div>';
        }

        exit;
    }

    /**
     * Site offline gate.
     *
     * Guests see a full warning page and exit.
     * Staff see a soft notice and may continue.
     */
    public static function isClosed(int|string $class = 0): void
    {
        if (!empty(CONFIG['SITE_ONLINE'])) {
            return;
        }

        $msg = (string) (CONFIG['OFFLINEMSG'] ?? 'Site is offline');

        // Note: $class parameter is unused — staff check uses isStaff().
        if (!self::isStaff()) {
            if (function_exists('theme_header') && function_exists('theme_footer')) {
                theme_header(__('Closed'));
                alert($msg, 'info');
                theme_footer();
            } else {
                echo htmlspecialchars($msg, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
            exit;
        }

        // Staff see a soft notice only.
        echo '<center>'
            . (function_exists('e') ? e($msg) : htmlspecialchars($msg, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))
            . '</center>';
    }
}
