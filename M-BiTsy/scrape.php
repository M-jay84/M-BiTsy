<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * BitTorrent scrape endpoint.
 *
 * Standalone script — does not use the main app bootstrap.
 *
 * Supports:
 *   - v1 torrents
 *   - v2-only (truncated SHA-256 as 20-byte tracker hash)
 *   - Hybrid (info_hash and info_hash2)
 *   - Binary 20-byte or 40-char hex info_hash
 *   - Multiple hashes per request (max 50)
 *
 * Flow:
 *   1. Bootstrap (limits, config, headers)
 *   2. Logging + error handlers
 *   3. Helpers (fail)
 *   4. Database connection
 *   5. Parse info_hash list from QUERY_STRING
 *   6. Lookup torrents
 *   7. Map requested hashes → stats
 *   8. Bencoded response
 */

// =============================================================================
// 1. Bootstrap
// =============================================================================

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('max_execution_time', '5');
ini_set('memory_limit', '64M');

ob_start();

define('RUNAPP', true);

require_once 'Backend/config/config.php';
define(
    'CONFIG',
    require 'Backend/config/cache.php'
);

define('LOG_PATH', 'storage/logs');
define('DEBUG', false); // set true only while debugging

header('Content-Type: text/plain; charset=utf-8');
header('Connection: close');

// =============================================================================
// 2. Logging
// =============================================================================

/**
 * Append a line to scrape_error.log.
 */
function scrape_log(string $message): void
{
    $dir = (string) LOG_PATH;

    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @file_put_contents($dir . '/scrape_error.log', $line, FILE_APPEND | LOCK_EX);
}

/**
 * Debug log — only writes when DEBUG is true.
 */
function scrape_debug(string $message): void
{
    if (!DEBUG) {
        return;
    }

    scrape_log($message);
}

// Catch normal PHP errors / warnings.
set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline): bool {
    scrape_log("PHP Error [$errno]: $errstr in $errfile:$errline");
    return true;
});

// Catch uncaught exceptions.
set_exception_handler(function (Throwable $e): void {
    scrape_log('Uncaught Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    scrape_fail('Internal Server Error');
});

// Catch fatal errors that never reach the normal handler.
register_shutdown_function(function (): void {
    $error = error_get_last();

    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        scrape_log('FATAL: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
    }
});

// =============================================================================
// 3. Helpers
// =============================================================================

/**
 * Send a bencoded failure response and exit.
 */
function scrape_fail(string $message): never
{
    scrape_log('FAIL: ' . $message);

    // d14:failure reasonN:messagee
    $body = 'd14:failure reason' . strlen($message) . ':' . $message . 'e';

    if (ob_get_length()) {
        ob_clean();
    }

    header('Content-Length: ' . strlen($body));
    echo $body;
    exit;
}

// =============================================================================
// 4. Database connection
// =============================================================================

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHAR,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => true,
        ]
    );
} catch (Throwable $e) {
    scrape_log('DB Connect: ' . $e->getMessage());
    scrape_fail('Database unavailable');
}

// =============================================================================
// 5. Parse info_hash list from QUERY_STRING
// =============================================================================
// PHP’s $_GET corrupts binary values — parse the raw query string instead.

$queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');

if ($queryString === '' || strlen($queryString) > 16384) {
    scrape_fail('Invalid request');
}

/** @var array<string, true> $hashSet */
$hashSet = [];

foreach (explode('&', $queryString) as $item) {
    if (!str_starts_with($item, 'info_hash=')) {
        continue;
    }

    $raw = rawurldecode(substr($item, 10));

    // Accept binary 20-byte or 40-char hex.
    if (strlen($raw) === 20) {
        $hex = bin2hex($raw);
    } elseif (strlen($raw) === 40 && ctype_xdigit($raw)) {
        $hex = strtolower($raw);
    } else {
        scrape_fail('Invalid info_hash');
    }

    $hashSet[$hex] = true;
}

$hashes = array_keys($hashSet);

if ($hashes === []) {
    scrape_fail('No info_hash supplied');
}

if (count($hashes) > 50) {
    scrape_fail('Too many info_hash values');
}

$requestedHashes = array_fill_keys($hashes, true);

// =============================================================================
// 6. Lookup torrents
// =============================================================================

$placeholders = implode(',', array_fill(0, count($hashes), '?'));

$sql = "
    SELECT
        info_hash,
        info_hash2,
        seeders,
        leechers,
        times_completed
    FROM torrents
    WHERE
        (
            info_hash IN ($placeholders)
            OR info_hash2 IN ($placeholders)
        )
        AND banned = 'no'
        AND visible = 'yes'
";

try {
    $stmt = $pdo->prepare($sql);
    // Bind the hash list twice (once for info_hash, once for info_hash2).
    $stmt->execute(array_merge($hashes, $hashes));
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
    scrape_log('SQL: ' . $e->getMessage());
    scrape_fail('Database error');
}

// =============================================================================
// 7. Map requested hashes → stats
// =============================================================================

/** @var array<string, array{complete:int, downloaded:int, incomplete:int}> $files */
$files = [];

foreach ($rows as $row) {
    $stats = [
        'complete'   => max(0, (int) $row['seeders']),
        'downloaded' => max(0, (int) $row['times_completed']),
        'incomplete' => max(0, (int) $row['leechers']),
    ];

    // Match against both v1 and v2 hash columns.
    foreach (['info_hash', 'info_hash2'] as $column) {
        $hex = strtolower((string) ($row[$column] ?? ''));

        if (
            strlen($hex) !== 40
            || !ctype_xdigit($hex)
            || !isset($requestedHashes[$hex])
        ) {
            continue;
        }

        $files[$hex] = $stats;
    }
}

// =============================================================================
// 8. Bencoded response
// =============================================================================

ksort($files, SORT_STRING);

$output = 'd5:filesd';

foreach ($files as $hex => $data) {
    $binaryHash = hex2bin($hex);

    if ($binaryHash === false || strlen($binaryHash) !== 20) {
        continue;
    }

    $output .= '20:' . $binaryHash;
    $output .= 'd8:completei' . $data['complete'] . 'e';
    $output .= '10:downloadedi' . $data['downloaded'] . 'e';
    $output .= '10:incompletei' . $data['incomplete'] . 'e';
    $output .= 'e';
}

$output .= 'ee';

if (ob_get_length()) {
    ob_clean();
}

header('Content-Length: ' . strlen($output));
echo $output;
exit;