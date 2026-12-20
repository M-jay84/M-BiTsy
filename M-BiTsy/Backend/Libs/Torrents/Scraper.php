<?php

declare(strict_types=1);

namespace Backend\Libs\Torrents;

use Backend\Libs\DB;
use PDO;
use Throwable;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * External tracker scrape (HTTP/HTTPS and UDP).
 *
 * Supports v1 and hybrid torrents (info_hash / info_hash2 as 40-char hex).
 * Never sums hybrid hash results — keeps the best single response
 * (highest seeders + leechers).
 *
 * Public entry points:
 *   ScrapeId()   — scrape one torrent by database id (with claim lock)
 *   Scrape()     — scrape a single hex hash against a tracker list
 *   ScrapeAll()  — batch-scrape external torrents that are due
 */
class Scraper
{
    /** Default maximum trackers to try per torrent. */
    private const MAX_TRACKERS = 20;

    /** Default network timeout in seconds. */
    private const DEFAULT_TIMEOUT = 4;

    // =========================================================================
    // 1. Public API
    // =========================================================================

    /**
     * Scrape one torrent by database id.
     *
     * Claims the row via last_scrape so concurrent workers do not all scrape it.
     * Only external torrents whose last_scrape is null or older than 2 days
     * are eligible.
     *
     * @param int                   $id          torrents.id
     * @param array|string|null     $annlist     Override announce list; null = from DB
     * @param string                $infohash    Optional override for info_hash
     * @param int                   $maxTrackers Cap on trackers to try
     * @param int                   $timeout     Network timeout (seconds)
     * @return bool True when statistics were written
     */
    public static function ScrapeId(
        int $id,
        array|string|null $annlist = null,
        string $infohash = '',
        int $maxTrackers = self::MAX_TRACKERS,
        int $timeout = self::DEFAULT_TIMEOUT
    ): bool {
        if ($id < 1) {
            return false;
        }

        $timeout     = max(1, min($timeout, 30));
        $maxTrackers = max(1, min($maxTrackers, 100));

        try {
            // Atomic claim: only one worker gets rowCount === 1.
            $claim = DB::run(
                "UPDATE torrents
                 SET last_scrape = UTC_TIMESTAMP()
                 WHERE id = ?
                   AND external = 'yes'
                   AND (
                       last_scrape IS NULL
                       OR last_scrape <= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)
                   )",
                [$id]
            );

            if ($claim->rowCount() !== 1) {
                // Already scraped recently, or not external.
                return false;
            }

            $torrent = DB::run(
                'SELECT info_hash, info_hash2, announcelist
                 FROM torrents WHERE id = ? LIMIT 1',
                [$id]
            )->fetch(PDO::FETCH_ASSOC);

            if (!is_array($torrent)) {
                return false;
            }

            if ($annlist === null) {
                $annlist = $torrent['announcelist'] ?? '';
            }

            $trackers = array_slice(self::FlattenTrackers($annlist), 0, $maxTrackers);
            if ($trackers === []) {
                return false;
            }

            // Collect v1 and (optional) v2 hex hashes.
            $hashes = [];
            $hash1  = strtolower(trim($infohash !== '' ? $infohash : (string) ($torrent['info_hash'] ?? '')));
            $hash2  = strtolower(trim((string) ($torrent['info_hash2'] ?? '')));

            if (preg_match('/^[a-f0-9]{40}$/', $hash1)) {
                $hashes[] = $hash1;
            }
            if (preg_match('/^[a-f0-9]{40}$/', $hash2) && $hash2 !== $hash1) {
                $hashes[] = $hash2;
            }

            if ($hashes === []) {
                return false;
            }

            // Keep the single best response (do not sum hybrid results).
            $best      = null;
            $bestScore = -1;

            foreach ($hashes as $hash) {
                foreach ($trackers as $tracker) {
                    $result = self::ScrapeTracker($hash, $tracker, $timeout);
                    if ($result === null) {
                        continue;
                    }
                    $score = $result['seeders'] + $result['leechers'];
                    if ($score > $bestScore) {
                        $best      = $result;
                        $bestScore = $score;
                    }
                }
            }

            if ($best === null) {
                return false;
            }

            DB::run(
                'UPDATE torrents
                 SET seeders = ?, leechers = ?, times_completed = ?
                 WHERE id = ?',
                [$best['seeders'], $best['leechers'], $best['completed'], $id]
            );

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Scrape a single 40-char hex infohash against trackers.
     *
     * Returns the best (highest seeders+leechers) response, or null.
     *
     * @return array{seeders:int, leechers:int, completed:int}|null
     */
    public static function Scrape(
        string $infohash,
        array|string $trackers,
        int $maxTrackers = self::MAX_TRACKERS,
        int $timeout = self::DEFAULT_TIMEOUT
    ): ?array {
        $infohash = strtolower(trim($infohash));
        if (!preg_match('/^[a-f0-9]{40}$/', $infohash)) {
            return null;
        }

        $timeout     = max(1, min($timeout, 30));
        $maxTrackers = max(1, min($maxTrackers, 100));
        $list        = array_slice(self::FlattenTrackers($trackers), 0, $maxTrackers);

        $best      = null;
        $bestScore = -1;

        foreach ($list as $tracker) {
            $result = self::ScrapeTracker($infohash, $tracker, $timeout);
            if ($result === null) {
                continue;
            }
            $score = $result['seeders'] + $result['leechers'];
            if ($score > $bestScore) {
                $best      = $result;
                $bestScore = $score;
            }
        }

        return $best;
    }

    /**
     * Batch-scrape external torrents that are due (last_scrape older than 2 days).
     *
     * @return array{attempted:int, updated:int}
     */
    public static function ScrapeAll(int $limit = 50, int $timeout = self::DEFAULT_TIMEOUT): array
    {
        $limit   = max(1, min($limit, 500));
        $timeout = max(1, min($timeout, 30));
        $result  = ['attempted' => 0, 'updated' => 0];

        try {
            // Never-scraped rows first, then oldest last_scrape.
            $ids = DB::run(
                "SELECT id FROM torrents
                 WHERE external = 'yes'
                   AND (
                       last_scrape IS NULL
                       OR last_scrape <= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)
                   )
                 ORDER BY last_scrape IS NOT NULL ASC, last_scrape ASC
                 LIMIT " . $limit
            )->fetchAll(PDO::FETCH_COLUMN);

            foreach ($ids as $id) {
                $result['attempted']++;
                if (self::ScrapeId((int) $id, null, '', self::MAX_TRACKERS, $timeout)) {
                    $result['updated']++;
                }
            }
        } catch (Throwable) {
            // Return partial counts on failure.
        }

        return $result;
    }

    // =========================================================================
    // 2. Per-tracker dispatch
    // =========================================================================

    /**
     * Scrape one tracker URL (HTTP/HTTPS or UDP).
     *
     * @return array{seeders:int, leechers:int, completed:int}|null
     */
    private static function ScrapeTracker(string $infohash, string $tracker, int $timeout): ?array
    {
        $tracker = trim($tracker);
        if ($tracker === '') {
            return null;
        }

        if (str_starts_with(strtolower($tracker), 'udp://')) {
            return self::UdpScrape($infohash, $tracker, $timeout);
        }

        if (
            str_starts_with(strtolower($tracker), 'http://')
            || str_starts_with(strtolower($tracker), 'https://')
        ) {
            return self::HttpScrape($infohash, $tracker, $timeout);
        }

        // Unsupported scheme (e.g. wss://).
        return null;
    }

    // =========================================================================
    // 3. HTTP / HTTPS scrape
    // =========================================================================

    /**
     * HTTP(S) scrape against a tracker announce URL.
     *
     * Converts /announce → /scrape and appends info_hash as a binary query param.
     *
     * @return array{seeders:int, leechers:int, completed:int}|null
     */
    private static function HttpScrape(string $infohash, string $tracker, int $timeout): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $parts = parse_url($tracker);
        if (
            $parts === false
            || empty($parts['scheme'])
            || empty($parts['host'])
            || !in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)
        ) {
            return null;
        }

        // Derive scrape path from announce path.
        $path = (string) ($parts['path'] ?? '');
        if (preg_match('~/announce(\.php)?$~i', $path)) {
            $path = (string) preg_replace('~/announce(\.php)?$~i', '/scrape$1', $path);
        } elseif (!preg_match('~/scrape(\.php)?$~i', $path)) {
            $path = rtrim($path, '/') . '/scrape';
        }

        // Bracket IPv6 hosts.
        $host = (string) $parts['host'];
        if (str_contains($host, ':')) {
            $host = '[' . trim($host, '[]') . ']';
        }

        $url = strtolower((string) $parts['scheme']) . '://' . $host;
        if (isset($parts['port'])) {
            $url .= ':' . (int) $parts['port'];
        }
        $url .= $path;
        $url .= !empty($parts['query']) ? ('?' . $parts['query'] . '&') : '?';
        // Trackers expect the raw 20-byte hash, percent-encoded.
        $url .= 'info_hash=' . rawurlencode((string) hex2bin($infohash));

        $curl = curl_init();
        if ($curl === false) {
            return null;
        }

        try {
            curl_setopt_array($curl, [
                CURLOPT_URL            => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => $timeout,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT      => 'PHP Torrent Scraper/1.0',
            ]);

            $response = curl_exec($curl);
            if ($response === false || curl_getinfo($curl, CURLINFO_HTTP_CODE) !== 200) {
                return null;
            }

            return self::ParseHttpResponse((string) $response, (string) hex2bin($infohash));
        } catch (Throwable) {
            return null;
        } finally {
            curl_close($curl);
        }
    }

    /**
     * Decode a bencoded HTTP scrape response and extract stats for one hash.
     *
     * @return array{seeders:int, leechers:int, completed:int}|null
     */
    private static function ParseHttpResponse(string $response, string $binaryHash): ?array
    {
        try {
            $decoded = Bencode::decode($response);
            if (!is_array($decoded) || !isset($decoded['files']) || !is_array($decoded['files'])) {
                return null;
            }

            $files = $decoded['files'];
            // Keys in the "files" dict are the raw 20-byte info hashes.
            if (!isset($files[$binaryHash]) || !is_array($files[$binaryHash])) {
                return null;
            }

            $file = $files[$binaryHash];
            if (!isset($file['complete'], $file['incomplete'], $file['downloaded'])) {
                return null;
            }

            return [
                'seeders'   => max(0, (int) $file['complete']),
                'leechers'  => max(0, (int) $file['incomplete']),
                'completed' => max(0, (int) $file['downloaded']),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    // =========================================================================
    // 4. UDP scrape (BEP 15)
    // =========================================================================

    /**
     * UDP tracker scrape: connect → scrape.
     *
     * Protocol summary:
     *   1. Send connect request  (action 0) with a random transaction id
     *   2. Receive connection id
     *   3. Send scrape request   (action 2) with connection id + info hash
     *   4. Receive seeders / completed / leechers
     *
     * @return array{seeders:int, leechers:int, completed:int}|null
     */
    private static function UdpScrape(string $infohash, string $tracker, int $timeout): ?array
    {
        if (!extension_loaded('sockets')) {
            return null;
        }

        $parts = parse_url($tracker);
        if ($parts === false || empty($parts['host']) || empty($parts['port'])) {
            return null;
        }

        $host = (string) $parts['host'];
        $port = (int) $parts['port'];
        if ($port < 1 || $port > 65535) {
            return null;
        }

        // Resolve hostname; reject if resolution fails.
        $ip = gethostbyname($host);
        if ($ip === $host && filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $socket = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if ($socket === false) {
            return null;
        }

        try {
            $tv = ['sec' => max(1, $timeout), 'usec' => 0];
            @socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, $tv);
            @socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, $tv);

            if (!@socket_connect($socket, $ip, $port)) {
                return null;
            }

            // ---- Connect request ----
            // Magic protocol id 0x41727101980, action 0, random transaction.
            $transaction = random_int(1, 0x7fffffff);
            $packet = hex2bin('0000041727101980') . pack('N2', 0, $transaction);

            if (@socket_send($socket, $packet, strlen($packet), 0) === false) {
                return null;
            }

            $response = '';
            if (@socket_recv($socket, $response, 2048, 0) === false || strlen($response) < 16) {
                return null;
            }

            $header = unpack('Naction/Ntransaction', substr($response, 0, 8));
            if ($header === false || $header['action'] !== 0 || $header['transaction'] !== $transaction) {
                return null;
            }

            $connectionId = substr($response, 8, 8);

            // ---- Scrape request ----
            $transaction = random_int(1, 0x7fffffff);
            $packet = $connectionId . pack('N2', 2, $transaction) . hex2bin($infohash);

            if (@socket_send($socket, $packet, strlen($packet), 0) === false) {
                return null;
            }

            $response = '';
            if (@socket_recv($socket, $response, 2048, 0) === false || strlen($response) < 8) {
                return null;
            }

            $header = unpack('Naction/Ntransaction', substr($response, 0, 8));
            if ($header === false || $header['action'] === 3) {
                // Action 3 = error response from tracker.
                return null;
            }

            if (
                $header['action'] !== 2
                || $header['transaction'] !== $transaction
                || strlen($response) < 20
            ) {
                return null;
            }

            $stats = unpack('Nseeders/Ncompleted/Nleechers', substr($response, 8, 12));
            if ($stats === false) {
                return null;
            }

            return [
                'seeders'   => (int) $stats['seeders'],
                'leechers'  => (int) $stats['leechers'],
                'completed' => (int) $stats['completed'],
            ];
        } catch (Throwable) {
            return null;
        } finally {
            socket_close($socket);
        }
    }

    // =========================================================================
    // 5. Tracker list normalisation
    // =========================================================================

    /**
     * Flatten a tracker list into a unique list of http(s)/udp URLs.
     *
     * Accepts:
     *   - PHP-serialised announce-list arrays
     *   - Nested arrays (BEP 12 tiers)
     *   - Newline-separated plain text
     *
     * @return list<string>
     */
    private static function FlattenTrackers(array|string|null $trackers): array
    {
        if (is_string($trackers)) {
            $decoded = @unserialize($trackers, ['allowed_classes' => false]);
            if (is_array($decoded)) {
                $trackers = $decoded;
            } else {
                $trackers = preg_split('/[\r\n]+/', $trackers, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            }
        }

        if (!is_array($trackers)) {
            return [];
        }

        $result = [];

        // Recursive walk for nested announce-list tiers.
        $walk = static function (array $items) use (&$walk, &$result): void {
            foreach ($items as $item) {
                if (is_array($item)) {
                    $walk($item);
                    continue;
                }
                if (!is_string($item)) {
                    continue;
                }
                $item = trim($item);
                if ($item !== '' && preg_match('~^(https?|udp)://~i', $item)) {
                    $result[] = $item;
                }
            }
        };
        $walk($trackers);

        return array_values(array_unique($result));
    }
}