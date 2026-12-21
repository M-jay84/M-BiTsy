<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * System environment check (Administrator only).
 *
 * Reports PHP version, extensions, recommended settings, disk space,
 * OPcache, writable paths, database tables, and server information.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

defined('RUNAPP') or exit('No direct access');

// ------------------------------------------------------------------
// Access
// ------------------------------------------------------------------
$admin = Auth::user();
if (!$admin || !$admin->isStaff || $admin->level !== 'Administrator') {
    redirect('home', 'Only Administrator Allowed', 'info');
}

// Optional: show full phpinfo
if (isset($_GET['phpinfo'])) {
    phpinfo();
    exit;
}

// ------------------------------------------------------------------
// Helpers
// ------------------------------------------------------------------
function get_php_setting(string $val): string
{
    $r = ini_get($val);
    if ($r === false || $r === '' || $r === '0') {
        return 'OFF';
    }
    return ($r === '1' || strtolower((string)$r) === 'on') ? 'ON' : (string)$r;
}

function ok(bool $condition): string
{
    return $condition
        ? '<b><font color="green">OK</font></b>'
        : '<b><font color="red">Missing</font></b>';
}

function color(bool $condition): string
{
    return $condition ? 'green' : 'red';
}

function format_bytes(int $bytes, int $precision = 2): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}

$admin = Auth::user();
if ($admin->level === 'Administrator') {
    // ------------------------------------------------------------------
    // Collect data
    // ------------------------------------------------------------------
    $phpVersionOk = version_compare(PHP_VERSION, '8.6.1', '>=');

    // name => [loaded, description]
    $extensions = [
        'PDO'      => [extension_loaded('PDO'),      'Required – Database driver'],
        'sockets'  => [extension_loaded('sockets'),  'Required – UDP scraping'],
        'mbstring' => [extension_loaded('mbstring'), 'Recommended – Multi-byte string handling'],
        'gd'       => [extension_loaded('gd'),       'Recommended – Image processing (WebP, avatars, thumbnails). Works without but limited'],
        'zlib'     => [extension_loaded('zlib'),     'Recommended – Compression (gzip)'],
        'xml'      => [extension_loaded('xml'),      'Recommended – XML parsing'],
        'curl'     => [function_exists('curl_init'),  'Recommended – Faster external torrent scraping & API calls'],
        'openssl'  => [extension_loaded('openssl'),  'Recommended – HTTPS / torrent encryption support'],
        'bcmath'   => [extension_loaded('bcmath'),   'Recommended – Better IPv6 & large number handling'],
        'fileinfo' => [extension_loaded('fileinfo'), 'Recommended – Better MIME type detection'],
        'intl'     => [extension_loaded('intl'),     'Optional – Advanced localization & number/date formatting'],
    ];

    // [Label, ini key, Recommended, Why]
    $phpRecommended = [
        [
            'Display Errors',
            'display_errors',
            'OFF',
            'On a live site errors should be logged, not shown to users (security + cleaner UI)'
        ],
        [
            'File Uploads',
            'file_uploads',
            'ON',
            'Required for uploading torrents, avatars, attachments, NFO files, etc.'
        ],
        [
            'allow_url_fopen',
            'allow_url_fopen',
            'ON',
            'Needed for external scraping, TMDB, and fetching remote resources'
        ],
        [
            'Session auto start',
            'session.auto_start',
            'OFF',
            'Better to start sessions manually in code for more control'
        ],
        [
            'Output Buffering',
            'output_buffering',
            'OFF',
            'Usually fine either way. OFF gives more control over output'
        ],
        [
            'Register Globals',
            'register_globals',
            'OFF',
            'Removed years ago. Must stay OFF (major security risk if ever enabled)'
        ],
        [
            'Safe Mode',
            'safe_mode',
            'OFF',
            'Removed in PHP 5.4+. Should always be OFF'
        ],
    ];

    $configPath     = BASEROOT . '/Backend/config/config.php';
    $configWritable = $configPath && file_exists($configPath) && is_writable($configPath);
    $documentRoot  = str_replace('\\', '/', getcwd());

    // Extra server info
    $serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
    $os             = PHP_OS . ' (' . php_uname('s') . ' ' . php_uname('r') . ')';
    $memoryLimit    = ini_get('memory_limit');
    $maxExecution   = ini_get('max_execution_time') . 's';
    $uploadMax      = ini_get('upload_max_filesize');
    $postMax        = ini_get('post_max_size');
    $timezone       = date_default_timezone_get();
    $currentTime    = date('Y-m-d H:i:s');
    $phpSapi        = php_sapi_name();
    $processUser    = function_exists('posix_getpwuid')
        ? (posix_getpwuid(posix_geteuid())['name'] ?? 'Unknown')
        : get_current_user();

    // Disk space
    $diskPath    = defined('BASEROOT') ? BASEROOT : '/';
    $diskFree    = @disk_free_space($diskPath);
    $diskTotal   = @disk_total_space($diskPath);
    $diskUsed    = ($diskTotal && $diskFree) ? $diskTotal - $diskFree : null;
    $diskPercent = ($diskTotal && $diskFree) ? round(($diskUsed / $diskTotal) * 100, 1) : null;

    // OPcache
    $opcacheEnabled = function_exists('opcache_get_status') && ($tmp = opcache_get_status(false));
    $opcacheStatus  = $opcacheEnabled ? $tmp : null;

    // Writable paths
    $writablePaths = [
        'ATTACHMENT_PATH' => defined('ATTACHMENT_PATH') ? ATTACHMENT_PATH : null,
        'AVATAR_PATH'     => defined('AVATAR_PATH')     ? AVATAR_PATH     : null,
        'CACHE_PATH'      => defined('CACHE_PATH')      ? CACHE_PATH      : null,
        'IMAGE_PATH'      => defined('IMAGE_PATH')      ? IMAGE_PATH      : null,
        'LANG_PATH'       => defined('LANG_PATH')       ? LANG_PATH       : null,
        'LOG_PATH'        => defined('LOG_PATH')        ? LOG_PATH        : null,
        'NFOS_PATH'       => defined('NFOS_PATH')       ? NFOS_PATH       : null,
        'TORRENT_PATH'    => defined('TORRENT_PATH')    ? TORRENT_PATH    : null,
        'TMDB_PATH'       => defined('TMDB_PATH')       ? TMDB_PATH       : null,
    ];

    // Database
    $dbError        = null;
    $sqlMode        = null;
    $dbVersion      = null;
    $existingTables = [];
    $requiredTables = [
        "addedrequests",
        "attachments",
        "bans",
        "bookmarks",
        "bonus",
        "categories",
        "clients",
        "comments",
        "countries",
        "faq",
        "forumcats",
        "forum_posts",
        "forum_forums",
        "forum_readposts",
        "forum_topics",
        "friends",
        "groups",
        "guests",
        "languages",
        "likes",
        "log",
        "messages",
        "news",
        "peers",
        "permissions",
        "ratings",
        "reports",
        "requests",
        "rules",
        "snatched",
        "shoutbox",
        "staffmessages",
        "stylesheets",
        "tasks",
        "tags",
        "tmdb",
        "torrentlang",
        "torrenttag",
        "torrents",
        "users",
        "warnings"
    ];

    try {
        $stmt = DB::run("SHOW VARIABLES LIKE 'sql_mode'");
        $row = $stmt->fetch(PDO::FETCH_NUM);
        $sqlMode = $row[1] ?? 'Unknown';

        $stmt = DB::run("SELECT VERSION()");
        $dbVersion = $stmt->fetchColumn();

        $stmt = DB::run("SHOW TABLES");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $existingTables[] = $row[0];
        }
    } catch (Throwable $e) {
        $dbError = $e->getMessage();
    }

    // ------------------------------------------------------------------
    // View
    // ------------------------------------------------------------------
    theme_admin_header(__('Website Settings'));
    block_begin(__('Website Settings'));
    theme_admin_panel();
    render_flash();
    ?>

    <!-- === phpinfo link === -->
    <div class="text-center" style="margin-bottom:15px;">
        <a href="?phpinfo=1" target="_blank" class="ttbtn">View Full PHP Info</a>
    </div>
    <!-- === /phpinfo link === -->

    <!-- === Extensions + recommended settings === -->
    <div class="row">

        <!-- LEFT: Extensions -->
        <div class="col-6">
            <table class="table" width="100%" cellpadding="4" cellspacing="0">
                <tr>
                    <td colspan="2" class="text-center"><b>Extensions</b></td>
                </tr>
                <tr>
                    <td width="35%">
                        PHP ≥ 8.6<br>
                        <small>Required minimum version 8.5</small>
                    </td>
                    <td>
                        <?= $phpVersionOk
                            ? '<font color="green"><b>Yes</b></font>'
                            : '<font color="red"><b>No</b></font>' ?>
                        <br><small><?= e(PHP_VERSION) ?></small>
                    </td>
                </tr>

                <?php foreach ($extensions as $name => $info): ?>
                    <?php [$loaded, $desc] = $info; ?>
                    <tr>
                        <td>
                            <?= e($name) ?><br>
                            <small><?= e($desc) ?></small>
                        </td>
                        <td><?= ok($loaded) ?></td>
                    </tr>
                <?php endforeach; ?>

                <tr>
                    <td>
                        config.php writable<br>
                        <small>Should be read-only on live site</small>
                    </td>
                    <td>
                        <?= $configWritable
                            ? '<font color="red"><b>Yes (Security Risk!)</b></font>'
                            : '<font color="green"><b>No (Good)</b></font>' ?>
                    </td>
                </tr>
            </table>
        </div>

        <!-- RIGHT: Settings -->
        <div class="col-6">
            <table class="table" width="100%" cellpadding="4" cellspacing="0">
                <tr>
                    <td colspan="3" class="text-center"><b>Recommended Settings (Live Site)</b></td>
                </tr>
                <tr>
                    <td><b>Directive</b></td>
                    <td width="12%"><b>Rec.</b></td>
                    <td width="12%"><b>Actual</b></td>
                </tr>

                <?php foreach ($phpRecommended as $item): ?>
                    <?php
                    [$label, $key, $recommended, $why] = $item;
                    $actual = get_php_setting($key);
                    $isOk = strtoupper($actual) === strtoupper($recommended);
                    ?>
                    <tr>
                        <td>
                            <?= e($label) ?><br>
                            <small><?= e($why) ?></small>
                        </td>
                        <td><?= e($recommended) ?></td>
                        <td>
                            <font color="<?= color($isOk) ?>"><?= e($actual) ?></font>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
    <!-- === /Extensions + recommended settings === -->

    <br>

    <!-- === Disk space + OPcache === -->
    <div class="row">
        <div class="col-6">
            <table class="table" width="100%" cellpadding="4" cellspacing="0">
                <tr>
                    <td colspan="2" class="text-center"><b>Disk Space</b></td>
                </tr>
                <?php if ($diskFree !== false && $diskTotal !== false): ?>
                    <tr>
                        <td>Free</td>
                        <td><b><?= format_bytes((int)$diskFree) ?></b></td>
                    </tr>
                    <tr>
                        <td>Used</td>
                        <td><?= format_bytes((int)$diskUsed) ?> / <?= format_bytes((int)$diskTotal) ?> (<?= $diskPercent ?>%)</td>
                    </tr>
                    <?php if ($diskPercent > 90): ?>
                        <tr>
                            <td colspan="2">
                                <font color="red"><b>Warning: Disk almost full!</b></font>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="2">
                            <font color="red">Unable to read disk space</font>
                        </td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>

        <div class="col-6">
            <table class="table" width="100%" cellpadding="4" cellspacing="0">
                <tr>
                    <td colspan="2" class="text-center"><b>OPcache</b></td>
                </tr>
                <?php if ($opcacheEnabled && $opcacheStatus): ?>
                    <tr>
                        <td>Status</td>
                        <td>
                            <font color="green"><b>Enabled</b></font>
                        </td>
                    </tr>
                    <tr>
                        <td>Memory Used</td>
                        <td><?= format_bytes($opcacheStatus['memory_usage']['used_memory'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td>Memory Free</td>
                        <td><?= format_bytes($opcacheStatus['memory_usage']['free_memory'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td>Cached Scripts</td>
                        <td><?= (int)($opcacheStatus['opcache_statistics']['num_cached_scripts'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td>Hits</td>
                        <td><?= number_format($opcacheStatus['opcache_statistics']['hits'] ?? 0) ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="2">
                            <font color="red"><b>Disabled / Not available</b></font>
                        </td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
    <!-- === /Disk space + OPcache === -->

    <br>

    <!-- === Writable storage paths === -->
    <table class="table" width="100%" cellpadding="4" cellspacing="0">
        <tr>
            <td colspan="3" class="text-center">
                <b>Storage Paths</b><br>
                <small>Recommended: 755 or 775, owned by the web server user</small>
            </td>
        </tr>
        <tr>
            <td width="22%"><b>Name</b></td>
            <td><b>Path</b></td>
            <td width="15%"><b>Status</b></td>
        </tr>
        <?php foreach ($writablePaths as $name => $path): ?>
            <tr>
                <td><?= e($name) ?></td>
                <td><small><?= $path ? e($path) : '<font color="red">Not defined</font>' ?></small></td>
                <td>
                    <?php if (!$path): ?>
                        <font color="red"><b>NOT DEFINED</b></font>
                    <?php elseif (!file_exists($path)): ?>
                        <font color="red"><b>MISSING</b></font>
                    <?php elseif (!is_writable($path)): ?>
                        <font color="red"><b>NOT WRITABLE</b></font>
                    <?php else: ?>
                        <font color="green"><b>Writable</b></font>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <!-- === /Writable storage paths === -->

    <br>

    <!-- === Database === -->
    <table class="table" width="100%" cellpadding="4" cellspacing="0">
        <tr>
            <td colspan="2" class="text-center"><b>Database</b></td>
        </tr>

        <?php if ($dbError): ?>
            <tr>
                <td colspan="2">
                    <font color="red"><b>Error:</b></font> <?= e($dbError) ?>
                </td>
            </tr>
        <?php else: ?>
            <tr>
                <td width="30%">SQL Mode</td>
                <td>
                    <font color="green"><?= e($sqlMode) ?></font>
                </td>
            </tr>
            <tr>
                <td>Database Version</td>
                <td><?= e($dbVersion ?? 'Unknown') ?></td>
            </tr>
            <tr>
                <td colspan="2"><b>Table Status</b></td>
            </tr>
            <tr>
                <td colspan="2">
                    <div class="row">
                        <?php foreach ($requiredTables as $table): ?>
                            <?php $exists = in_array($table, $existingTables, true); ?>
                            <div class="col-6" style="margin-bottom:3px;">
                                <?= e($table) ?>:
                                <?php if ($exists): ?>
                                    <font color="green"><b>OK</b></font>
                                <?php else: ?>
                                    <font color="red"><b>MISSING</b></font>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </td>
            </tr>
        <?php endif; ?>
    </table>
    <!-- === /Database === -->

    <br>

    <!-- === Server information === -->
    <table class="table" width="100%" cellpadding="4" cellspacing="0">
        <tr>
            <td colspan="2" class="text-center"><b>Server Information</b></td>
        </tr>
        <tr>
            <td width="30%">Web Server</td>
            <td><?= e($serverSoftware) ?></td>
        </tr>
        <tr>
            <td>Operating System</td>
            <td><?= e($os) ?></td>
        </tr>
        <tr>
            <td>PHP SAPI</td>
            <td><?= e($phpSapi) ?></td>
        </tr>
        <tr>
            <td>Process User</td>
            <td><?= e($processUser) ?></td>
        </tr>
        <tr>
            <td>Memory Limit</td>
            <td><?= e($memoryLimit) ?></td>
        </tr>
        <tr>
            <td>Max Execution Time</td>
            <td><?= e($maxExecution) ?></td>
        </tr>
        <tr>
            <td>Upload Max / Post Max</td>
            <td><?= e($uploadMax) ?> / <?= e($postMax) ?></td>
        </tr>
        <tr>
            <td>Timezone / Server Time</td>
            <td><?= e($timezone) ?> / <?= e($currentTime) ?></td>
        </tr>
        <tr>
            <td>Document Root</td>
            <td><code><?= e($documentRoot) ?></code></td>
        </tr>
    </table>
    <!-- === /Server information === -->

<?php
}

block_end();
theme_admin_footer();