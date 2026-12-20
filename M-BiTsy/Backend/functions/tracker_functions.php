<?php

declare(strict_types=1);

use Backend\Libs\DB;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Tracker helper functions.
 *
 * Utilities used across the tracker:
 *   - Secrets / sizes / strings
 *   - Timezones & elapsed time
 *   - Image handling
 *   - User display helpers
 *
 * Naming is kept for backward compatibility with existing call sites.
 */

// =============================================================================
// 1. Secrets / sizes / strings
// =============================================================================

/**
 * Generate a random alphanumeric string.
 *
 * Suitable for invite keys, user secrets, tokens, etc.
 * Uses cryptographically secure random_int().
 *
 * @param int $len Desired length (minimum 1)
 */
function mksecret(int $len = 20): string
{
    $len   = max(1, $len);
    $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    $max   = strlen($chars) - 1;
    $str   = '';

    for ($i = 0; $i < $len; $i++) {
        $str .= $chars[random_int(0, $max)];
    }

    return $str;
}

/**
 * Format a byte value as a human-readable size (B, kB, MB, …).
 *
 * @param int|float|string|null $s         Bytes
 * @param int                   $precision Decimal places
 */
function mksize(int|float|string|null $s, int $precision = 2): string
{
    $suffixes = ['B', 'kB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];

    $bytes = (float) ($s ?? 0);

    if (!is_finite($bytes) || $bytes <= 0) {
        return '0 B';
    }

    // Which power of 1024 fits the value.
    $power = (int) floor(log($bytes, 1024));

    // Keep suffix index within valid bounds.
    $power = max(0, min($power, count($suffixes) - 1));

    $value = $bytes / (1024 ** $power);

    return number_format($value, max(0, $precision)) . ' ' . $suffixes[$power];
}

/**
 * Truncate a string and append "..." when it exceeds $car characters.
 *
 * Uses multibyte functions when available so UTF-8 is handled correctly.
 *
 * @param string $vTxt Original text
 * @param int    $car  Maximum character length
 */
function CutName(string $vTxt, int $car): string
{
    $car = max(0, $car);

    // Prefer multibyte-aware truncation.
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($vTxt, 'UTF-8') > $car) {
            return mb_substr($vTxt, 0, $car, 'UTF-8') . '...';
        }

        return $vTxt;
    }

    // Fallback for environments without mbstring.
    if (strlen($vTxt) > $car) {
        return substr($vTxt, 0, $car) . '...';
    }

    return $vTxt;
}

/**
 * Parse size strings such as "1.5 GB" into bytes.
 *
 * Accepts optional unit: B, KB, MB, GB, TB (case-insensitive).
 * Returns 0.0 when the input cannot be parsed.
 */
function strtobytes(string $str): float
{
    $str = trim($str);

    if (!preg_match('/^([\d.]+)\s*([kmgt]?b)?$/i', $str, $matches)) {
        return 0.0;
    }

    $num    = (float) $matches[1];
    $suffix = strtolower($matches[2] ?? 'b');

    // Binary units (powers of 1024).
    return match ($suffix) {
        'tb'    => $num * 1099511627776,
        'gb'    => $num * 1073741824,
        'mb'    => $num * 1048576,
        'kb'    => $num * 1024,
        default => $num,
    };
}

/**
 * Return a coloured HTML span for a share ratio.
 *
 * Colour bands:
 *   < 0.5  red
 *   < 1.0  orange
 *   < 1.5  yellow
 *   < 2.0  green
 *   >= 2.0 blue
 */
function get_ratio_color(int|float|string|null $ratio): string
{
    $raw = (string) ($ratio ?? '---');

    // No ratio available.
    if ($raw === '---' || $raw === '') {
        return "<span style='color:#FFFFFF'>---</span>";
    }

    $n = (float) $ratio;

    $color = match (true) {
        $n < 0.5  => '#fc0313',
        $n < 1.0  => '#fc6203',
        $n < 1.5  => '#ebc334',
        $n < 2.0  => '#1a7d09',
        default   => '#0d6efd',
    };

    return "<span style='color:{$color}'>" . e($raw) . '</span>';
}

/**
 * Calculate a health icon index (0–10) from seeder / leecher counts.
 *
 *  0  = no activity, or only leechers
 * 10  = more seeders than leechers (healthy)
 */
function health(int $leechers, int $seeders): int
{
    // Dead torrent or no seeders.
    if (($leechers === 0 && $seeders === 0) || ($leechers > 0 && $seeders === 0)) {
        return 0;
    }

    // More seeders than leechers → full health.
    if ($seeders > $leechers) {
        return 10;
    }

    // Scale remaining cases by seeder/leecher percentage.
    $ratio = ($seeders / max(1, $leechers)) * 100;

    return match (true) {
        $ratio < 15 => 1,
        $ratio < 25 => 2,
        $ratio < 35 => 3,
        $ratio < 45 => 4,
        $ratio < 55 => 5,
        $ratio < 65 => 6,
        $ratio < 75 => 7,
        $ratio < 85 => 8,
        $ratio < 95 => 9,
        default     => 10,
    };
}

/**
 * Output NFO file contents for a torrent id.
 *
 * Looks for {NFOS_PATH}/{id}.nfo and converts classic CP437 when possible.
 */
function displaynfo(int $id): void
{
    if (!defined('NFOS_PATH') || NFOS_PATH === '') {
        echo '<p class="text-center">' . e(__('Issue with nfo path')) . '</p>';
        return;
    }

    $path = rtrim((string) NFOS_PATH, "/\\") . DIRECTORY_SEPARATOR . $id . '.nfo';

    if (!is_file($path) || !is_readable($path)) {
        echo '<p class="text-center">' . e(__('No file found')) . '</p>';
        return;
    }

    $raw = (string) file_get_contents($path);

    // Old NFOs are often stored in CP437 — convert to UTF-8 when possible.
    if (function_exists('mb_convert_encoding')) {
        $nfo = @mb_convert_encoding($raw, 'UTF-8', 'CP437') ?: $raw;
    } elseif (function_exists('iconv')) {
        $nfo = @iconv('CP437', 'UTF-8//IGNORE', $raw) ?: $raw;
    } else {
        $nfo = $raw;
    }

    echo '<pre class="nfo-view">' . e($nfo) . '</pre>';
}

// =============================================================================
// 2. Timezones & time helpers
// =============================================================================

/**
 * Offset (minutes) => [label, PHP timezone identifier]
 *
 * Used by the profile timezone dropdown (timeZoneDropDown).
 * user_timezone_date() only needs the numeric offset from the session.
 *
 * @var array<string, array{0: string, 1: string}>
 */
$tzs = [
    '-720' => ['(GMT - 12:00 hours) Enitwetok, Kwajalien', 'Pacific/Kwajalein'],
    '-660' => ['(GMT - 11:00 hours) Midway Island, Samoa', 'Pacific/Samoa'],
    '-600' => ['(GMT - 10:00 hours) Hawaii', 'Etc/GMT+10'],
    '-540' => ['(GMT - 9:00 hours) Alaska', 'America/Anchorage'],
    '-480' => ['(GMT - 8:00 hours) Pacific Time (US & Canada)', 'America/Los_Angeles'],
    '-420' => ['(GMT - 7:00 hours) Mountain Time (US & Canada)', 'America/Denver'],
    '-360' => ['(GMT - 6:00 hours) Central Time (US & Canada), Mexico City', 'America/Chicago'],
    '-300' => ['(GMT - 5:00 hours) Eastern Time (US & Canada), Bogota, Lima, Quito', 'America/New_York'],
    '-240' => ['(GMT - 4:00 hours) Atlantic Time (Canada), Caracas, La Paz', 'America/Guadeloupe'],
    '-210' => ['(GMT - 3:30 hours) Newfoundland', 'America/St_Johns'],
    '-180' => ['(GMT - 3:00 hours) Brazil, Buenos Aires, Georgetown, Falkland Isl.', 'Etc/GMT+3'],
    '-120' => ['(GMT - 2:00 hours) Mid-Atlantic, Ascention Isl., St Helena', 'Atlantic/St_Helena'],
    '-60'  => ['(GMT - 1:00 hour) Azores, Cape Verde Islands', 'Atlantic/Azores'],
    '0'    => ['(GMT) Casablanca, Dublin, Edinburgh, London, Lisbon, Monrovia', 'Europe/London'],
    '60'   => ['(GMT + 1:00 hour) Amsterdam, Berlin, Copenhagen, Madrid, Paris, Rome', 'Europe/Rome'],
    '120'  => ['(GMT + 2:00 hours) Kaliningrad, South Africa, Warsaw', 'Europe/Kaliningrad'],
    '180'  => ['(GMT + 3:00 hours) Baghdad, Riyadh, Moscow, Nairobi', 'Africa/Nairobi'],
    '210'  => ['(GMT + 3:30 hours) Tehran', 'Asia/Tehran'],
    '240'  => ['(GMT + 4:00 hours) Abu Dhabi, Baku, Muscat, Tbilisi', 'Asia/Tbilisi'],
    '270'  => ['(GMT + 4:30 hours) Kabul', 'Asia/Kabul'],
    '300'  => ['(GMT + 5:00 hours) Ekaterinburg, Islamabad, Karachi, Tashkent', 'Asia/Tashkent'],
    '330'  => ['(GMT + 5:30 hours) Bombay, Calcutta, Madras, New Delhi', 'Asia/Calcutta'],
    '360'  => ['(GMT + 6:00 hours) Almaty, Dhaka, Khulna', 'Asia/Dhaka'],
    '420'  => ['(GMT + 7:00 hours) Bangkok, Hanoi, Jakarta', 'Asia/Bangkok'],
    '480'  => ['(GMT + 8:00 hours) Beijing, Hong Kong, Perth, Singapore, Taipei', 'Asia/Taipei'],
    '540'  => ['(GMT + 9:00 hours) Osaka, Sapporo, Seoul, Tokyo, Yakutsk', 'Asia/Tokyo'],
    '570'  => ['(GMT + 9:30 hours) Adelaide, Darwin', 'Australia/Adelaide'],
    '600'  => ['(GMT + 10:00 hours) Melbourne, Papua New Guinea, Sydney, Vladivostok', 'Australia/Sydney'],
    '660'  => ['(GMT + 11:00 hours) Magadan, New Caledonia, Solomon Islands', 'Asia/Magadan'],
    '720'  => ['(GMT + 12:00 hours) Auckland, Wellington, Fiji, Marshall Island', 'Pacific/Auckland'],
];

/**
 * Convert a timestamp / datetime string to the visitor’s timezone.
 *
 * Offset is taken from $_SESSION['tzoffset'] (minutes west/east of UTC).
 * No DateTime class — only time() / strtotime() / date().
 *
 * @param mixed $timestamp  Unix timestamp, datetime string, or null (= now)
 * @param bool  $return_int When true, return adjusted Unix time instead of a formatted string
 */
function user_timezone_date(mixed $timestamp = null, bool $return_int = false): string|int
{
    // Normalise input to a Unix timestamp.
    if ($timestamp === null || $timestamp === '') {
        $ts = time();
    } elseif (is_numeric($timestamp)) {
        $ts = (int) $timestamp;
    } else {
        $parsed = strtotime((string) $timestamp);
        $ts = $parsed !== false ? $parsed : time();
    }

    // Apply visitor offset (minutes → seconds).
    $offsetMin = (int) ($_SESSION['tzoffset'] ?? 0);
    $ts += $offsetMin * 60;

    return $return_int ? $ts : date('Y-m-d H:i:s', $ts);
}

/**
 * Build HTML <option> list for the timezone dropdown.
 *
 * @param int|string|null $tzoffset Currently selected offset (minutes)
 */
function timeZoneDropDown(int|string|null $tzoffset = 0): string
{
    global $tzs;

    $html = '';
    $keys = array_keys($tzs);
    sort($keys, SORT_NUMERIC);

    foreach ($keys as $key) {
        $label = $tzs[$key][0];
        $sel   = ((string) $tzoffset === (string) $key) ? " selected='selected'" : '';

        $html .= '<option value="' . e((string) $key) . '"' . $sel . '>'
               . e($label)
               . "</option>\n";
    }

    return $html;
}

/**
 * Short human-readable “time ago” string (max 2 units).
 *
 * Accepts a Unix timestamp or a datetime string.
 *
 * Examples:
 *   "1 year 6 month"
 *   "2 week 3 day"
 *   "5 day 4 hr"
 *   "2 hr 15 min"
 *   "< 1 min"
 */
function get_elapsed_time(int|string $input): string
{
    // Normalise input to a Unix timestamp.
    if (is_numeric($input)) {
        $ts = (int) $input;
    } else {
        $parsed = strtotime((string) $input);
        $ts = $parsed !== false ? $parsed : time();
    }

    $now  = (int) (time() ?? time());
    $diff = $now - $ts;

    if ($diff < 0) {
        return 'in future';
    }
    if ($diff < 60) {
        return '< 1 min';
    }

    // Break the difference into units (largest first).
    $years   = (int) floor($diff / 31536000);  // 365 days
    $diff   %= 31536000;
    $months  = (int) floor($diff / 2592000);   // 30 days
    $diff   %= 2592000;
    $weeks   = (int) floor($diff / 604800);    // 7 days
    $diff   %= 604800;
    $days    = (int) floor($diff / 86400);
    $diff   %= 86400;
    $hours   = (int) floor($diff / 3600);
    $diff   %= 3600;
    $minutes = (int) floor($diff / 60);

    // Collect at most two units (always singular short form).
    $parts = [];

    if ($years > 0) {
        $parts[] = $years . ' y';
    }
    if ($months > 0) {
        $parts[] = $months . ' m';
    }
    if ($weeks > 0 && count($parts) < 2) {
        $parts[] = $weeks . ' w';
    }
    if ($days > 0 && count($parts) < 2) {
        $parts[] = $days . ' d';
    }
    if ($hours > 0 && count($parts) < 2) {
        $parts[] = $hours . ' h';
    }
    if ($minutes > 0 && count($parts) < 2) {
        $parts[] = $minutes . ' min';
    }

    return implode(' ', $parts);
}

// =============================================================================
// 3. Images
// =============================================================================

/**
 * Save an uploaded image.
 *
 * Behaviour:
 *   - Resizes only when the image exceeds $maxWidth / $maxHeight (never upscales).
 *   - Converts JPEG/PNG to WebP when GD supports it.
 *   - Leaves GIF and WebP unchanged.
 *   - Falls back to the original format if WebP conversion fails.
 *
 * @return string|false Saved filename on success, false on failure
 */
function save_image(
    string $source,
    string $directory,
    string $filename,
    int $maxWidth = 1600,
    int $maxHeight = 1600
): string|false {
    // Must be a real uploaded file.
    if (!is_uploaded_file($source)) {
        return false;
    }

    $info = @getimagesize($source);

    if (!$info || empty($info['mime'])) {
        return false;
    }

    $mime = $info['mime'];

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    if (!isset($extensions[$mime])) {
        return false;
    }

    // Ensure the destination directory exists.
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        return false;
    }

    $directory = rtrim($directory, "/\\");
    $extension = $extensions[$mime];

    // GIF / WebP: store as-is (no re-encode).
    if ($mime === 'image/gif' || $mime === 'image/webp') {
        $target = $directory . '/' . $filename . '.' . $extension;
        return move_uploaded_file($source, $target) ? basename($target) : false;
    }

    // No GD / no WebP support: keep original format.
    if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
        $target = $directory . '/' . $filename . '.' . $extension;
        return move_uploaded_file($source, $target) ? basename($target) : false;
    }

    $contents = file_get_contents($source);

    if ($contents === false) {
        return false;
    }

    $original = @imagecreatefromstring($contents);

    if (!$original) {
        return false;
    }

    $width  = imagesx($original);
    $height = imagesy($original);

    if ($width < 1 || $height < 1) {
        imagedestroy($original);
        return false;
    }

    // Scale down only — never enlarge.
    $scale     = min(1.0, $maxWidth / $width, $maxHeight / $height);
    $newWidth  = max(1, (int) round($width * $scale));
    $newHeight = max(1, (int) round($height * $scale));

    $image = imagecreatetruecolor($newWidth, $newHeight);

    if (!$image) {
        imagedestroy($original);
        return false;
    }

    // Preserve transparency for PNG sources.
    imagealphablending($image, false);
    imagesavealpha($image, true);
    $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
    imagefill($image, 0, 0, $transparent);

    imagecopyresampled(
        $image,
        $original,
        0, 0, 0, 0,
        $newWidth,
        $newHeight,
        $width,
        $height
    );

    // Prefer WebP output.
    $target = $directory . '/' . $filename . '.webp';
    $saved  = @imagewebp($image, $target, 85);

    imagedestroy($original);
    imagedestroy($image);

    if ($saved) {
        return basename($target);
    }

    // Conversion failed — fall back to the original upload format.
    if (is_file($target)) {
        @unlink($target);
    }

    $target = $directory . '/' . $filename . '.' . $extension;

    return move_uploaded_file($source, $target) ? basename($target) : false;
}

/**
 * Convert a local image (relative or absolute path) to a data URI.
 *
 * Returns an empty string on failure.
 * Uses a simple per-request cache so the same file is only read once.
 */
function data_uri(string $path): string
{
    static $cache = [];

    // Already computed this request?
    if (isset($cache[$path])) {
        return $cache[$path];
    }

    // Resolve relative paths against the site root.
    $fullPath = $path;
    if (!str_starts_with($path, '/') && !preg_match('#^[A-Z]:\\\\#i', $path)) {
        $fullPath = URLROOT . '/' . ltrim($path, '/');
    }

    if (!is_file($fullPath) || !is_readable($fullPath)) {
        return $cache[$path] = '';
    }

    $mime = mime_content_type($fullPath) ?: '';

    $allowed = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/svg+xml',
        'image/x-icon',
        'image/vnd.microsoft.icon',
    ];

    if (!in_array($mime, $allowed, true)) {
        return $cache[$path] = '';
    }

    $data = file_get_contents($fullPath);

    if ($data === false) {
        return $cache[$path] = '';
    }

    return $cache[$path] = 'data:' . $mime . ';base64,' . base64_encode($data);
}

// =============================================================================
// 4. Users / display names
// =============================================================================

/**
 * Coloured username link with donation / warned / disabled indicators.
 *
 * Looks up the user + group colour, then builds a profile link.
 * Returns “System” when the id is invalid or the user does not exist.
 *
 * @param int|string|null $id User id
 */
function coloredname(int|string|null $id): string
{
    $id = (int) $id;

    if ($id < 1) {
        return e(__('System'));
    }

    $row = DB::run(
        "SELECT u.id, u.username, u.donated, u.warned, u.enabled, g.Color
         FROM users u
         INNER JOIN `groups` g ON g.group_id = u.class
         WHERE u.id = ?",
        [$id]
    )->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return e(__('System'));
    }

    $name = e((string) $row['username']);

    // Optional status icons.
    $star = ((float) ($row['donated'] ?? 0) > 0)
        ? " <i class='fa fa-star' style='color:orange' title='" . e(__('Donated')) . "'></i>"
        : '';

    $warn = (($row['warned'] ?? '') === 'yes')
        ? " <img src='" . e(url('storage/theme/default/images/misc/warn.webp')) . "' alt='warn'>"
        : '';

    $disabled = (($row['enabled'] ?? '') === 'no')
        ? " <img src='" . e(url('storage/theme/default/images/misc/disabled.webp')) . "' alt='disabled'>"
        : '';

    // Sanitise the group colour (hex only).
    $color = ltrim((string) ($row['Color'] ?? 'ffffff'), '#');
    $color = preg_match('/^[a-fA-F0-9]{3,6}$/', $color) ? $color : 'ffffff';

    return "<a href='" . e(url('profile/view/' . (int) $row['id'])) . "'>"
         . "<span style='color:#{$color}'>{$name}{$star}{$warn}{$disabled}</span>"
         . '</a>';
}

/**
 * Return the group level name for a class / group id.
 *
 * @param int|string|null $i Group id
 */
function get_user_class_name(int|string|null $i): string
{
    $row = DB::run(
        'SELECT level FROM `groups` WHERE group_id = ?',
        [(int) $i]
    )->fetch(PDO::FETCH_ASSOC);

    return (string) ($row['level'] ?? '');
}