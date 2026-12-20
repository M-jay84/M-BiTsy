<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\DB;
use PDO;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Snatch lists (user / torrent / HNR / complete filters).
 *
 * $mode is a whitelist key only — never raw SQL from the client.
 *
 * Modes:
 *   user / torrent / complete / incomplete
 *   hnr / pending / seeded / uploaded
 *   allcomplete / allseeded          (staff global)
 *   myhnr / mycomplete / myseeded    (user-scoped)
 *
 * @return array{
 *   stmt: list<array<string, mixed>>,
 *   pager: string,
 *   count: int
 * }
 */
class SnatchedHelper
{
    // =========================================================================
    // 1. Config helpers
    // =========================================================================

    /**
     * Seed time required in seconds (must match announce + cleanup).
     * e.g. 86400 = 24h, 172800 = 48h
     */
    public static function seedLimit(): int
    {
        return (int) (CONFIG['HNR_SEEDTIME'] ?? 172800);
    }

    /**
     * Bonus cost to clear one HnR: 10 points per 500 MB (rounded up, min 10).
     */
    public static function hnrBonusCost(int $sizeBytes): int
    {
        if ($sizeBytes <= 0) {
            return 10;
        }

        $chunk = 500 * 1024 * 1024; // 500 MB

        return (int) max(10, (int) ceil($sizeBytes / $chunk) * 10);
    }

    // =========================================================================
    // 2. List query
    // =========================================================================

    /**
     * Build a paginated snatch list for the given mode.
     *
     * @param string     $mode  Whitelisted filter key (see class docblock)
     * @param int|string $value uid or tid depending on mode
     */
    public static function join(string $mode, int|string $value = 0): array
    {
        $seedLimit = self::seedLimit();
        $valueInt  = (int) $value;

        /**
         * Whitelist map: mode → SQL fragment + bound parameter(s).
         * param null means no bind (global filter).
         *
         * @var array<string, array{sql: string, param: mixed}> $map
         */
        $map = [
            'user'        => ['sql' => 's.uid = ?',                                              'param' => $valueInt],
            'torrent'     => ['sql' => 's.tid = ?',                                              'param' => $valueInt],
            'complete'    => ['sql' => "s.tid = ? AND s.completed = '1'",                        'param' => $valueInt],
            'incomplete'  => ['sql' => "s.tid = ? AND s.completed = '0'",                        'param' => $valueInt],
            'hnr'         => ['sql' => "s.hnr = 'yes' AND s.done = 'no'",                        'param' => null],
            'pending'     => ['sql' => "s.hnr = 'yes' AND s.hitrunwarn = 'pending'",             'param' => null],
            'seeded'      => ['sql' => 's.uid = ? AND s.last_time >= ?',                         'param' => [$valueInt, $seedLimit]],
            'uploaded'    => ['sql' => 's.uid = ? AND s.upload > 0',                             'param' => $valueInt],
            // Staff global overviews
            'allcomplete' => ['sql' => "s.completed = '1'",                                      'param' => null],
            'allseeded'   => ['sql' => "s.last_time >= ? AND s.completed = '1'",                 'param' => $seedLimit],
            // User-scoped (value = uid)
            'myhnr'       => ['sql' => "s.uid = ? AND s.hnr = 'yes' AND s.done = 'no'",         'param' => $valueInt],
            'mycomplete'  => ['sql' => "s.uid = ? AND s.completed = '1'",                        'param' => $valueInt],
            'myseeded'    => ['sql' => "s.uid = ? AND s.last_time >= ? AND s.completed = '1'",  'param' => [$valueInt, $seedLimit]],
        ];

        // Unknown mode → hard stop (never interpolate client SQL).
        if (!isset($map[$mode])) {
            redirect('home', __('Action failed'), 'info');
        }

        $where  = $map[$mode]['sql'];
        $param  = $map[$mode]['param'];
        $params = $param === null ? [] : (array) $param;

        $count = (int) DB::run(
            "SELECT COUNT(*) FROM snatched s WHERE {$where}",
            $params
        )->fetchColumn();

        // Global staff modes use /snatch/admin/…; user modes use /snatch/view/…
        $pageUrl = in_array($mode, ['hnr', 'pending', 'allcomplete', 'allseeded'], true)
            ? url('snatch/admin/' . $mode . '?')
            : url('snatch/view/' . $valueInt . '/' . $mode . '?');

        [$pager, $limit] = pagination(25, $count, $pageUrl);

        $res = DB::run(
            "SELECT
                u.id, u.username, u.class,
                s.uid, s.tid, s.sid,
                s.upload, s.download,
                s.start_time, s.upload_time, s.last_time,
                s.completed, s.hnr, s.done, s.last_event,
                s.hitrun, s.hitrunwarn,
                t.name,
                (SELECT seeder FROM peers WHERE torrent = s.tid AND userid = s.uid LIMIT 1) AS seeding
             FROM snatched s
             INNER JOIN users u ON s.uid = u.id
             INNER JOIN torrents t ON s.tid = t.id
             WHERE u.status = 'confirmed'
               AND t.banned = 'no'
               AND {$where}
             ORDER BY s.start_time DESC
             {$limit}",
            $params
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'stmt'  => $res ?: [],
            'pager' => $pager,
            'count' => $count,
        ];
    }
}