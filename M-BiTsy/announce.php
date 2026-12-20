<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * BitTorrent announce endpoint (compact peers only).
 *
 * Standalone script — does not use the main app bootstrap.
 * Clients must send compact=1.
 *
 * Flow:
 *   1. Bootstrap (limits, config, headers)
 *   2. Logging + error handlers
 *   3. Helpers (fail, query param, response, PDO wrapper)
 *   4. Database connection
 *   5. Input validation
 *   6. Client ban check
 *   7. User / passkey check
 *   8. Transaction: torrent → peer → stats → swarm counts
 *   9. Compact peer list response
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
 * Append a line to announce_error.log.
 */
function announce_log(string $message): void
{
    $dir = (string) LOG_PATH;

    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @file_put_contents($dir . '/announce_error.log', $line, FILE_APPEND | LOCK_EX);
}

/**
 * Debug log — only writes when DEBUG is true.
 */
function announce_debug(string $message): void
{
    if (!DEBUG) {
        return;
    }

    announce_log($message);
}

// Catch normal PHP errors / warnings.
set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline): bool {
    announce_log("PHP Error [$errno]: $errstr in $errfile:$errline");
    return true; // prevent default handler
});

// Catch uncaught exceptions.
set_exception_handler(function (Throwable $e): void {
    announce_log('Uncaught Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    announce_fail('Internal Server Error');
});

// Catch fatal errors that never reach the normal handler.
register_shutdown_function(function (): void {
    $error = error_get_last();

    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        announce_log('FATAL: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
    }
});

// =============================================================================
// 3. Helpers
// =============================================================================

/**
 * Send a bencoded failure response and exit.
 *
 * Rolls back any open transaction first.
 */
function announce_fail(string $message): never
{
    global $pdo;

    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        try {
            $pdo->rollBack();
        } catch (Throwable) {
            // Ignore rollback errors during failure path.
        }
    }

    announce_log('FAIL: ' . $message);

    // d14:failure reasonN:messagee
    $body = 'd14:failure reason' . strlen($message) . ':' . $message . 'e';

    if (ob_get_length()) {
        ob_clean();
    }

    header('Content-Length: ' . strlen($body));
    echo $body;
    exit;
}

/**
 * Safely extract a binary-safe query parameter (info_hash / peer_id).
 *
 * PHP’s $_GET corrupts binary values — parse QUERY_STRING directly.
 */
function get_query_param(string $name): ?string
{
    $qs = $_SERVER['QUERY_STRING'] ?? '';

    if ($qs === '') {
        return null;
    }

    if (preg_match('/(?:^|&)' . preg_quote($name, '/') . '=([^&]*)/', $qs, $m)) {
        return rawurldecode($m[1]);
    }

    return null;
}

/**
 * Build a compact announce response (binary peer list).
 *
 * @param list<array{ip?: string, port?: int}> $peers
 */
function announce_response(array $peers, int $seeders = 0, int $leechers = 0): string
{
    $bin = '';

    foreach ($peers as $peer) {
        $ip   = (string) ($peer['ip'] ?? '');
        $port = (int) ($peer['port'] ?? 0);

        // Only IPv4 peers in the compact list.
        if (
            filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
            || $port < 1
            || $port > 65535
        ) {
            continue;
        }

        $packed = inet_pton($ip);

        if ($packed !== false) {
            $bin .= $packed . pack('n', $port);
        }
    }

    $interval    = (int) (CONFIG['ANNOUNCEINTERVAL'] ?? 600); // default 10 minutes
    $minInterval = (int) (CONFIG['MIN_INTERVAL'] ?? 30);

    return 'd8:completei' . $seeders
        . 'e10:incompletei' . $leechers
        . 'e8:intervali' . $interval
        . 'e12:min intervali' . $minInterval
        . 'e5:peers' . strlen($bin) . ':' . $bin
        . 'e';
}

/**
 * Run a PDO query / prepared statement, or fail the announce.
 */
function announce_pdo(PDO $pdo, string $sql, ?array $args = null): PDOStatement
{
    try {
        if ($args === null) {
            $stmt = $pdo->query($sql);

            if ($stmt === false) {
                throw new RuntimeException('Query failed');
            }

            return $stmt;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($args);

        return $stmt;
    } catch (Throwable $e) {
        announce_log('SQL: ' . $sql . ' | ' . $e->getMessage());
        announce_fail('Database Error');
    }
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
    announce_log('DB Connect: ' . $e->getMessage());
    announce_fail('Database unavailable');
}

// =============================================================================
// 5. Input validation
// =============================================================================

// Compact mode is mandatory.
if (!isset($_GET['compact']) || (string) $_GET['compact'] !== '1') {
    announce_fail('This tracker only supports compact=1');
}

// Binary-safe extraction (info_hash / peer_id must be exactly 20 bytes).
$rawHash = get_query_param('info_hash');
$rawPeer = get_query_param('peer_id');

if (!is_string($rawHash) || strlen($rawHash) !== 20) {
    announce_fail('Invalid info_hash');
}

if (!is_string($rawPeer) || strlen($rawPeer) !== 20) {
    announce_fail('Invalid peer_id');
}

$infoHash = bin2hex($rawHash);
$peerId   = bin2hex($rawPeer);

$port = filter_var($_GET['port'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535],
]);

if ($port === false) {
    announce_fail('Invalid port');
}

// uploaded / downloaded / left must be non-negative integers.
foreach (['uploaded', 'downloaded', 'left'] as $key) {
    $value = $_GET[$key] ?? '';

    if (!is_string($value) || !ctype_digit($value)) {
        announce_fail('Invalid ' . $key);
    }
}

$uploaded   = (int) $_GET['uploaded'];
$downloaded = (int) $_GET['downloaded'];
$left       = (int) $_GET['left'];

$event = strtolower((string) ($_GET['event'] ?? ''));

if (!in_array($event, ['', 'started', 'completed', 'stopped'], true)) {
    announce_fail('Invalid event');
}

$passkey = (string) ($_GET['passkey'] ?? '');
$ip      = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$seeder  = ($left === 0) ? 'yes' : 'no';
$agent   = substr($rawPeer, 0, 8); // first 8 bytes of peer_id ≈ client id

if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
    announce_fail('Invalid IP');
}

// How many peers the client wants back.
$peerLimit = (int) (CONFIG['PEER_LIMIT'] ?? 50);
$numwant   = $peerLimit;

if (isset($_GET['numwant']) && ctype_digit((string) $_GET['numwant'])) {
    $numwant = max(0, min((int) $_GET['numwant'], $peerLimit));
}

// =============================================================================
// 6. Client ban check
// =============================================================================

$banned = announce_pdo(
    $pdo,
    'SELECT 1 FROM clients WHERE agent_name = ? OR agent_name = ? LIMIT 1',
    [$agent, bin2hex($agent)]
)->fetchColumn();

if ($banned) {
    announce_fail('Client is banned');
}

// =============================================================================
// 7. User / passkey
// =============================================================================

$user = [
    'id'           => 0,
    'maxslots'     => 0,
    'can_download' => 'yes',
];
$uid = 0;

if ($passkey !== '') {
    if (!preg_match('/^[a-f0-9]{32}$/i', $passkey)) {
        announce_fail('Invalid passkey');
    }

    $row = announce_pdo(
        $pdo,
        'SELECT u.id, u.enabled, u.status, g.maxslots, p.can_download
         FROM users u
         INNER JOIN `groups` g ON u.class = g.group_id
         LEFT JOIN permissions p ON u.class = p.permission_id
         WHERE u.passkey = ?
         LIMIT 1',
        [$passkey]
    )->fetch();

    if (!$row) {
        announce_fail('Passkey not found');
    }

    if (($row['enabled'] ?? '') !== 'yes') {
        announce_fail('Account not enabled');
    }

    if (($row['status'] ?? '') !== 'confirmed') {
        announce_fail('Account not confirmed');
    }

    if (($row['can_download'] ?? 'no') !== 'yes') {
        announce_fail('No download permission');
    }

    $user = $row;
    $uid  = (int) $user['id'];
} elseif (!empty(CONFIG['MEMBERSONLY'])) {
    announce_fail('Passkey required');
}

// =============================================================================
// 8. Transaction
// =============================================================================

try {
    $pdo->beginTransaction();
} catch (Throwable $e) {
    announce_log($e->getMessage());
    announce_fail('Database transaction error');
}

// -----------------------------------------------------------------------------
// 8a. Torrent
// -----------------------------------------------------------------------------

$torrent = announce_pdo(
    $pdo,
    'SELECT id, banned, freeleech, times_completed
     FROM torrents
     WHERE info_hash = ? OR info_hash2 = ?
     LIMIT 1
     FOR UPDATE',
    [$infoHash, $infoHash]
)->fetch();

if (!$torrent) {
    announce_fail('Torrent not found');
}

if (($torrent['banned'] ?? '') === 'yes') {
    announce_fail('Torrent is banned');
}

$tid    = (int) $torrent['id'];
$isFree = ((string) ($torrent['freeleech'] ?? '') === '1');

// Stale peer timeout: 2 × announce interval.
$interval = max(300, (int) (CONFIG['ANNOUNCEINTERVAL'] ?? 300));
$timeout  = $interval * 2;

// Don't delete the peer currently announcing.
// We still need its previous counters to calculate the new deltas.
announce_pdo(
    $pdo,
    'DELETE FROM peers
     WHERE torrent = ?
       AND peer_id <> ?
       AND last_action < (NOW() - INTERVAL ? SECOND)',
    [$tid, $peerId, $timeout]
);

// -----------------------------------------------------------------------------
// 8b. Existing peer row
// -----------------------------------------------------------------------------

$peer = announce_pdo(
    $pdo,
    'SELECT
        seeder,
        userid,
        UNIX_TIMESTAMP(last_action) AS last_ts,
        uploaded,
        downloaded
     FROM peers
     WHERE torrent = ?
       AND peer_id = ?
     LIMIT 1
     FOR UPDATE',
    [$tid, $peerId]
)->fetch();

$isNewPeer = ($peer === false || $peer === null);
$peerUid = $isNewPeer ? $uid : (int) $peer['userid'];

// Allow an existing guest peer to become associated with its registered user.
// Do not allow a peer belonging to one registered user to be used by another.
$claimPeer = (
    !$isNewPeer
    && $peerUid === 0
    && $uid > 0
);

if (!$isNewPeer && !$claimPeer && $peerUid !== $uid) {
    announce_fail('Peer already associated with another account');
}

$wasSeeder = (
    !$isNewPeer
    && !$claimPeer
    && ($peer['seeder'] ?? '') === 'yes'
);

// -----------------------------------------------------------------------------
// 8c. Slot limit (leechers only)
// -----------------------------------------------------------------------------

if (($isNewPeer || $claimPeer) && $event !== 'stopped' && $uid > 0 && $seeder === 'no') {
    $maxSlots = (int) ($user['maxslots'] ?? 0);

    if ($maxSlots > 0) {
        $used = (int) announce_pdo(
            $pdo,
            "SELECT COUNT(DISTINCT torrent) FROM peers WHERE userid = ? AND seeder = 'no'",
            [$uid]
        )->fetchColumn();

        if ($used >= $maxSlots) {
            announce_fail('Maximum slots exceeded (' . $maxSlots . ')');
        }
    }
}

// -----------------------------------------------------------------------------
// 8d. Upload / download deltas since last announce
// -----------------------------------------------------------------------------

$now          = time();
$nowDate      = date('Y-m-d H:i:s');
$upthis       = 0;
$downthis     = 0;
$realDownThis = 0;
$elapsed      = 0;

if (!$isNewPeer && !$claimPeer) {
    $upthis       = max(0, $uploaded - (int) $peer['uploaded']);
    $realDownThis = max(0, $downloaded - (int) $peer['downloaded']);
    // Freeleech does not consume download ratio credit.
    $downthis = $isFree ? 0 : $realDownThis;
    // Only credit elapsed time if the previous announce was recent.
    $lastTs = (int) ($peer['last_ts'] ?? 0);

    if ($lastTs > 0) {
        $elapsed = max(0, $now - $lastTs);
        // Do not count time spent offline as seed time.
        if ($elapsed > $timeout) {
            $elapsed = 0;
        }
    }
}

// -----------------------------------------------------------------------------
// 8e. Member stats + snatched
// -----------------------------------------------------------------------------

if (
    $uid > 0
    && (
        $upthis > 0
        || $downthis > 0
        || $realDownThis > 0
        || $elapsed > 0
        || $isNewPeer
        || $claimPeer
        || $event === 'completed'
        || $event === 'stopped'
    )
) {
    // Ratio credit (freeleech → download credit stays 0).
    if ($upthis > 0 || $downthis > 0) {
        announce_pdo(
            $pdo,
            'UPDATE users SET uploaded = uploaded + ?, downloaded = downloaded + ? WHERE id = ?',
            [$upthis, $downthis, $uid]
        );
    }

    // completed is enum('0','1')
    $completedFlag = ($event === 'completed' && $left === 0) ? '1' : '0';

    // Only credit time when the peer was already a seeder
    // and remains a seeder in this announce.
    $seedDelta = (
        $wasSeeder &&
        $seeder === 'yes' &&
        $elapsed > 0 &&
        $elapsed <= $timeout
    ) ? (int) $elapsed : 0;

    announce_pdo(
        $pdo,
        'INSERT INTO snatched
            (uid, tid, start_time, upload_time, last_time, completed, last_event, upload, download)
         VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            upload      = upload + VALUES(upload),
            download    = download + VALUES(download),
            upload_time = VALUES(upload_time),
            last_time   = last_time + VALUES(last_time),
            last_event  = VALUES(last_event),
            completed   = IF(VALUES(completed) = \'1\', \'1\', completed)',
        [
            $uid,
            $tid,
            $now,            // start_time (INSERT only)
            $now,            // upload_time / last activity
            $seedDelta,      // added to last_time only when seeding
            $completedFlag,
            $event !== '' ? $event : 'announce',
            $upthis,
            $realDownThis,   // real bytes even on freeleech
        ]
    );
}

// Completed once: only when finishing (was not already a seeder).
$completedIncrement = ($event === 'completed' && $left === 0 && !$wasSeeder) ? 1 : 0;

/*
// ------------------------------------------------------------------
// Guest download → upload credit to seeders
// ------------------------------------------------------------------
if (!CONFIG['MEMBERSONLY'] && $uid === 0 && $downthis > 0 && $seeder === 'no') {
    // Option A – credit all current seeders
    announce_pdo(
        $pdo,
        "UPDATE users u
         INNER JOIN peers p ON p.userid = u.id
         SET u.uploaded = u.uploaded + ?
         WHERE p.torrent = ? AND p.seeder = 'yes' AND p.userid > 0",
        [$downthis, $tid]
    );

    // Option B – credit only torrent owner
    // announce_pdo(
    //     $pdo,
    //     "UPDATE users u INNER JOIN torrents t ON t.owner = u.id
    //      SET u.uploaded = u.uploaded + ? WHERE t.id = ?",
    //     [$downthis, $tid]
    // );
}
*/

// -----------------------------------------------------------------------------
// 8f. Peer row (insert / update / delete)
// -----------------------------------------------------------------------------

if ($event === 'stopped') {
    announce_pdo(
        $pdo,
        'DELETE FROM peers WHERE torrent = ? AND peer_id = ?',
        [$tid, $peerId]
    );
} elseif ($isNewPeer) {
    announce_pdo(
        $pdo,
        'INSERT INTO peers
            (connectable, torrent, peer_id, ip, passkey, port, uploaded, downloaded, to_go,
             started, last_action, seeder, userid, client)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [
            'yes',
            $tid,
            $peerId,
            $ip,
            $passkey,
            $port,
            $uploaded,
            $downloaded,
            $left,
            $nowDate,
            $nowDate,
            $seeder,
            $uid,
            $agent,
        ]
    );
} else {
    announce_pdo(
        $pdo,
        'UPDATE peers SET
            ip = ?, passkey = ?, port = ?, uploaded = ?, downloaded = ?, to_go = ?,
            last_action = ?, client = ?, seeder = ?, userid = ?
         WHERE torrent = ? AND peer_id = ?',
        [
            $ip,
            $passkey,
            $port,
            $uploaded,
            $downloaded,
            $left,
            $nowDate,
            $agent,
            $seeder,
            $uid,
            $tid,
            $peerId,
        ]
    );
}

// -----------------------------------------------------------------------------
// 8g. Swarm counts + torrent row
// -----------------------------------------------------------------------------

$counts = announce_pdo(
    $pdo,
    "SELECT
        COALESCE(SUM(seeder = 'yes'), 0) AS seeders,
        COALESCE(SUM(seeder = 'no'),  0) AS leechers
     FROM peers
     WHERE torrent = ?",
    [$tid]
)->fetch();

$seeders  = (int) ($counts['seeders'] ?? 0);
$leechers = (int) ($counts['leechers'] ?? 0);

announce_pdo(
    $pdo,
    "UPDATE torrents SET
        last_action     = ?,
        seeders         = ?,
        leechers        = ?,
        times_completed = times_completed + ?,
        visible         = 'yes'
     WHERE id = ?",
    [$nowDate, $seeders, $leechers, $completedIncrement, $tid]
);

try {
    $pdo->commit();
} catch (Throwable $e) {
    announce_log($e->getMessage());
    announce_fail('Database commit error');
}

// =============================================================================
// 9. Response
// =============================================================================

if ($event === 'stopped' || $numwant === 0) {
    $body = announce_response([], $seeders, $leechers);
} else {
    $peers = announce_pdo(
        $pdo,
        'SELECT ip, port FROM peers
         WHERE torrent = ? AND peer_id != ?
         ORDER BY last_action DESC
         LIMIT ' . (int) $numwant,
        [$tid, $peerId]
    )->fetchAll();

    $body = announce_response($peers ?: [], $seeders, $leechers);
}

if (ob_get_length()) {
    ob_clean();
}

header('Content-Length: ' . strlen($body));
echo $body;
exit;
