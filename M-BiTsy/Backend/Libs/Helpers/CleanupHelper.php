<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;
use Backend\Libs\Helpers\MessagesHelper;
use PDO;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Periodic site cleanup (peers, freeleech, warnings, HnR, bonus, etc.).
 *
 * Typical triggers:
 *   - Web:  CleanupHelper::autoClean() from Auth::user(true) (rate-limited)
 *   - Cron: CleanupHelper::autoClean() or CleanupHelper::run() from a CLI script
 *
 * Peer lifecycle:
 *   - Announce inserts/updates peers and last_action
 *   - Cleanup deletes peers that stopped announcing and refreshes counts
 *
 * Warning ladder (applyWarningLadder):
 *   active warnings → warned flag
 *   WARN_DLBAN_COUNT → downloadbanned (set only, never auto-cleared)
 *   WARN_BAN_COUNT   → account disabled
 */
class CleanupHelper
{
    // =========================================================================
    // 1. Entry points
    // =========================================================================

    /**
     * Gate: run full cleanup only when the interval has elapsed.
     *
     * Uses a conditional UPDATE on tasks.cleanup so two concurrent requests
     * cannot both claim the same tick.
     */
    public static function autoClean(): void
    {
        $now = (int) (time() ?? time());

        $row = DB::run(
            'SELECT last_time FROM tasks WHERE task = ? LIMIT 1',
            ['cleanup']
        )->fetch(PDO::FETCH_ASSOC);

        // First run ever — seed the task row, do not clean yet.
        if (!$row) {
            DB::run(
                'INSERT INTO tasks (task, last_time) VALUES (?, ?)',
                ['cleanup', $now]
            );
            return;
        }

        $last     = (int) $row['last_time'];
        $interval = max(60, (int) (CONFIG['AUTOCLEANINTERVAL'] ?? 600));

        if ($last + $interval > $now) {
            return; // Not due yet.
        }

        // Claim this tick (only one worker gets rowCount === 1).
        $claimed = DB::run(
            'UPDATE tasks SET last_time = ? WHERE task = ? AND last_time = ?',
            [$now, 'cleanup', $last]
        );

        if ($claimed->rowCount() < 1) {
            return;
        }

        self::run();
    }

    /**
     * Run all enabled cleanup jobs (no interval check).
     * Safe to call from cron after autoClean() or alone.
     */
    public static function run(): void
    {
        self::deletePeers();
        self::makeInvisible();
        self::bonus();
        self::vipUntil();
        self::pendingUser();
        self::deleteLogs();
        self::freeleech();

        if (!empty(CONFIG['RATIOWARNENABLE'])) {
            self::ratioWarn();
        }

        self::expiredWarn();
        self::isWarned();
        self::autoInvite(true); // false = off

        if (!empty(CONFIG['HNR_ENABLED'])) {
            self::hitAndRun();
        }
    }

    // =========================================================================
    // 2. Peers / torrents
    // =========================================================================

    /**
     * Drop peer rows that have not announced recently
     * and refresh seeders / leechers counts for local torrents.
     */
    public static function deletePeers(): void
    {
        $interval = max(600, (int) (CONFIG['ANNOUNCEINTERVAL'] ?? 600)); // min 10 minutes
        $timeout  = $interval * 2;                                       // e.g. 20 minutes

        $deadtime = date('Y-m-d H:i:s', (int) (time() ?? time()) - $timeout);

        // 1. Remove dead peers.
        DB::run('DELETE FROM peers WHERE last_action < ?', [$deadtime]);

        // 2. Recalculate seeders + leechers in one pass (local torrents only).
        DB::run("
            UPDATE torrents t
            LEFT JOIN (
                SELECT
                    torrent,
                    SUM(seeder = 'yes') AS seeders,
                    SUM(seeder = 'no')  AS leechers
                FROM peers
                GROUP BY torrent
            ) p ON t.id = p.torrent
            SET
                t.seeders  = COALESCE(p.seeders, 0),
                t.leechers = COALESCE(p.leechers, 0)
            WHERE t.external = 'no'
        ");
    }

    /**
     * Hide local torrents with no peers and no recent action.
     * External torrents are left alone (scraper owns their stats).
     */
    public static function makeInvisible(): void
    {
        $deadtime = (int) (time() ?? time())
            - max(0, (int) (CONFIG['MAXDEADTORRENTTIMEOUT'] ?? 0));

        if ($deadtime < 1) {
            return;
        }

        DB::run(
            "UPDATE torrents
             SET visible = 'no'
             WHERE visible = 'yes'
               AND last_action < FROM_UNIXTIME(?)
               AND seeders = 0
               AND leechers = 0
               AND external != 'yes'",
            [$deadtime]
        );
    }

    // =========================================================================
    // 3. Bonus / VIP / accounts / logs / freeleech
    // =========================================================================

    /**
     * Award seedbonus to current seeders on its own task interval.
     *
     * Amount = BONUSPERTIME × number of torrents each user is seeding.
     */
    public static function bonus(): void
    {
        $now = (int) (time() ?? time());

        $task = DB::run(
            'SELECT last_time FROM tasks WHERE task = ? LIMIT 1',
            ['bonus']
        )->fetch(PDO::FETCH_ASSOC);

        if (!$task) {
            DB::run(
                'INSERT INTO tasks (task, last_time) VALUES (?, ?)',
                ['bonus', $now]
            );
            return;
        }

        $lastTime = (int) $task['last_time'];
        $interval = max(60, (int) (CONFIG['ADDBONUS'] ?? 3600));

        if ($lastTime + $interval > $now) {
            return;
        }

        // Claim bonus tick.
        $claimed = DB::run(
            'UPDATE tasks SET last_time = ? WHERE task = ? AND last_time = ?',
            [$now, 'bonus', $lastTime]
        );

        if ($claimed->rowCount() < 1) {
            return;
        }

        $bonusPer = (float) (CONFIG['BONUSPERTIME'] ?? 0);

        if ($bonusPer <= 0) {
            return;
        }

        $seeders = DB::run(
            "SELECT userid, COUNT(*) AS seed_count
             FROM peers
             WHERE seeder = 'yes' AND userid > 0
             GROUP BY userid"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($seeders as $row) {
            $uid   = (int) $row['userid'];
            $count = (int) $row['seed_count'];

            if ($uid < 1 || $count < 1) {
                continue;
            }

            DB::run(
                'UPDATE users SET seedbonus = seedbonus + ? WHERE id = ?',
                [$bonusPer * $count, $uid]
            );
        }
    }

    /**
     * End VIP stays that have passed vipuntil.
     */
    public static function vipUntil(): void
    {
        $nowDate = (string) (date('Y-m-d H:i:s') ?? date('Y-m-d H:i:s'));

        $rows = DB::run(
            'SELECT id FROM users
             WHERE vip = 1
               AND vipuntil IS NOT NULL
               AND vipuntil < ?',
            [$nowDate]
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $uid = (int) $row['id'];
            if ($uid < 1) {
                continue;
            }

            MessagesHelper::newinsert([
                'sender'   => 0,
                'receiver' => $uid,
                'added'    => $nowDate,
                'subject'  => __('Your VIP stay has just expired'),
                'msg'      => __('Your VIP stay has just expired'),
                'unread'   => 'yes',
                'location' => 'in',
            ]);

            DB::run(
                'UPDATE users
                 SET vip = 0, vipuntil = NULL
                 WHERE id = ? AND vip = 1 AND vipuntil <= ?',
                [$uid, $nowDate]
            );
        }
    }

    /**
     * Delete pending accounts older than SIGNUPTIMEOUT.
     */
    public static function pendingUser(): void
    {
        $timeout = (int) (CONFIG['SIGNUPTIMEOUT'] ?? 0);

        if ($timeout < 1) {
            return;
        }

        $deadtime = (int) (time() ?? time()) - $timeout;

        DB::run(
            "DELETE FROM users WHERE status = 'pending' AND added < FROM_UNIXTIME(?)",
            [$deadtime]
        );
    }

    /**
     * Trim site log older than LOGCLEAN days.
     */
    public static function deleteLogs(): void
    {
        $days = max(1, (int) (CONFIG['LOGCLEAN'] ?? 28));
        $ts   = (int) (time() ?? time()) - ($days * 86400);

        DB::run(
            'DELETE FROM log WHERE added < FROM_UNIXTIME(?)',
            [$ts]
        );
    }

    /**
     * Auto freeleech for large torrents when FREELEECHGBON is enabled.
     * Threshold: CONFIG['FREELEECHGB'] (bytes).
     */
    public static function freeleech(): void
    {
        if (empty(CONFIG['FREELEECHGBON'])) {
            return;
        }

        $minSize = (int) (CONFIG['FREELEECHGB'] ?? 0);

        if ($minSize < 1) {
            return;
        }

        $rows = DB::run(
            "SELECT id, name FROM torrents
             WHERE banned = 'no' AND freeleech = 0 AND size >= ?",
            [$minSize]
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $tid = (int) $row['id'];

            if ($tid < 1) {
                continue;
            }

            DB::run('UPDATE torrents SET freeleech = 1 WHERE id = ?', [$tid]);

            LogsHelper::write(
                'Freeleech enabled on torrent #' . $tid
                    . ' (' . (string) ($row['name'] ?? '') . '), size ≥ ' . $minSize
            );
        }
    }

    // =========================================================================
    // 4. Auto invites
    // =========================================================================

    /**
     * Monthly auto-invites. Pass false to disable.
     */
    public static function autoInvite(bool $enabled = true): void
    {
        if (!$enabled) {
            return;
        }

        foreach (self::autoInviteRules() as $rule) {
            self::grantInvitesByRule($rule);
        }
    }

    /**
     * Rule list — edit here (or build from admin later).
     *
     * Keys:
     *   give          int    invites to add
     *   days          int    min days since last grant (invitedate)
     *   min_net_gb    float  uploaded - downloaded (GB), 0 = ignore
     *   min_age_days  int    account age in days, 0 = ignore
     *   classes       int[]  empty = all classes
     *   max           int    max invites a user may hold
     */
    private static function autoInviteRules(): array
    {
        return [
            // Heavy sharers: net ≥ 10 GB → 10 invites / month
            [
                'give'         => 10,
                'days'         => 30,
                'min_net_gb'   => 10.0,
                'min_age_days' => 0,
                'classes'      => [],
                'max'          => 50,
            ],
            // Members ≥ 6 months → 2 invites / month (if they didn't already match a higher rule this run, see note)
            [
                'give'         => 2,
                'days'         => 30,
                'min_net_gb'   => 0.0,
                'min_age_days' => 180,
                'classes'      => [],
                'max'          => 50,
            ],
        ];
    }

    /**
     * Apply a single invite rule.
     */
    private static function grantInvitesByRule(array $rule): void
    {
        $give        = max(0, (int) ($rule['give'] ?? 0));
        $days        = max(1, (int) ($rule['days'] ?? 30));
        $minNetGb    = (float) ($rule['min_net_gb'] ?? 0);
        $minAgeDays  = max(0, (int) ($rule['min_age_days'] ?? 0));
        $maxInvites  = max(1, (int) ($rule['max'] ?? 50));
        $classes     = $rule['classes'] ?? [];

        if ($give < 1) {
            return;
        }

        $now     = time();
        $cutoff  = $now - ($days * 86400);
        $nowDate = date('Y-m-d H:i:s');

        // Convert GB threshold into bytes.
        $netMin = (int) ($minNetGb * 1024 * 1024 * 1024);

        $ageMin = $minAgeDays * 86400;

        $sql = "SELECT id, username, invites
        FROM users
        WHERE enabled = 'yes'
          AND status = 'confirmed'
          AND warned = 'no'
          AND invites < ?
          AND (invitedate IS NULL OR UNIX_TIMESTAMP(invitedate) <= ?)";

        $params = [$maxInvites, $cutoff];

        // Net upload must support negative values.
        if ($minNetGb > 0) {
            $sql .= "
            AND (
                CAST(uploaded AS DECIMAL(20,0))
                -
                CAST(downloaded AS DECIMAL(20,0))
            ) >= ?";

            $params[] = $netMin;
        }

        // Minimum account age.
        if ($minAgeDays > 0) {
            $sql .= ' AND added <= FROM_UNIXTIME(?)';
            $params[] = $now - $ageMin;
        }

        // Optional eligible classes.
        if (!empty($classes)) {
            $ph = implode(',', array_fill(0, count($classes), '?'));
            $sql .= " AND class IN ($ph)";

            foreach ($classes as $c) {
                $params[] = (int) $c;
            }
        }

        $rows = DB::run($sql, $params)->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $uid  = (int) $row['id'];
            $have = (int) $row['invites'];

            if ($uid < 1 || $have >= $maxInvites) {
                continue;
            }

            $add = min($give, $maxInvites - $have);

            if ($add < 1) {
                continue;
            }

            DB::run(
                'UPDATE users SET invites = invites + ?, invitedate = ? WHERE id = ?',
                [$add, $nowDate, $uid]
            );

            LogsHelper::write(
                'Auto-invite: +' . $add . ' → ' . (string) ($row['username'] ?? $uid)
            );
        }
    }

    // =========================================================================
    // 5. Warning ladder
    // =========================================================================

    /**
     * Apply warn → downloadban → disable from TOTAL active warnings.
     *
     * Rules:
     *   - warned / ratiowarned flags follow active warning rows
     *   - downloadbanned may be SET by thresholds, but is never auto-cleared
     *     (staff must lift it)
     *   - account disable at WARN_BAN_COUNT active warnings
     */
    public static function applyWarningLadder(int $uid): void
    {
        if ($uid < 1) {
            return;
        }

        $active = (int) DB::run(
            "SELECT COUNT(*) FROM warnings WHERE userid = ? AND active = 'yes'",
            [$uid]
        )->fetchColumn();

        $hasRatio = (int) DB::run(
            "SELECT COUNT(*) FROM warnings
             WHERE userid = ? AND type = 'Poor Ratio' AND active = 'yes'",
            [$uid]
        )->fetchColumn() > 0;

        $dlBanAt = max(0, (int) (CONFIG['WARN_DLBAN_COUNT'] ?? 2));
        $banAt   = max(0, (int) (CONFIG['WARN_BAN_COUNT'] ?? 3));

        $user = DB::run(
            "SELECT enabled, downloadbanned, modcomment, username FROM users WHERE id = ? LIMIT 1",
            [$uid]
        )->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return;
        }

        // Sync warned / ratiowarned flags.
        DB::run(
            "UPDATE users SET warned = ?, ratiowarned = ? WHERE id = ?",
            [
                $active > 0 ? 'yes' : 'no',
                $hasRatio ? 'yes' : 'no',
                $uid,
            ]
        );

        // downloadbanned: set when any threshold holds it; never auto-clear.
        $hnrCount = (int) DB::run(
            "SELECT COUNT(*) FROM snatched WHERE uid = ? AND hnr = 'yes' AND done = 'no'",
            [$uid]
        )->fetchColumn();
        $hnrStop      = max(0, (int) (CONFIG['HNR_STOP_DL'] ?? 5));
        $ratioHoldsDl = !empty(CONFIG['RATIOWARN_STOP_DL']) && $hasRatio;
        $hnrHoldsDl   = $hnrStop > 0 && $hnrCount >= $hnrStop;
        $warnHoldsDl  = $dlBanAt > 0 && $active >= $dlBanAt;

        if ($warnHoldsDl || $hnrHoldsDl || $ratioHoldsDl) {
            if (($user['downloadbanned'] ?? '') !== 'yes') {
                DB::run(
                    "UPDATE users SET downloadbanned = 'yes' WHERE id = ?",
                    [$uid]
                );
            }
        }
        // Do not automatically set downloadbanned to 'no'.
        // Staff must explicitly lift download bans.

        // Disable account from warning count.
        if ($banAt > 0 && $active >= $banAt && ($user['enabled'] ?? '') === 'yes') {
            $mod = date('d/m/Y') . " - Disabled: {$active} active warnings\n"
                . (string) ($user['modcomment'] ?? '');
            DB::run(
                "UPDATE users SET enabled = 'no', modcomment = ? WHERE id = ?",
                [$mod, $uid]
            );
            LogsHelper::write(
                "User #{$uid} ({$user['username']}) disabled – {$active} active warnings"
            );
        }
    }

    /**
     * After HnR rows change (trade / admin / cure), sync HnR warning + ladder.
     */
    public static function syncAfterHnrChange(int $uid): void
    {
        if ($uid < 1) {
            return;
        }

        $hnrWarn = max(0, (int) (CONFIG['HNR_WARN'] ?? 3));
        $count   = (int) DB::run(
            "SELECT COUNT(*) FROM snatched WHERE uid = ? AND hnr = 'yes' AND done = 'no'",
            [$uid]
        )->fetchColumn();

        // Under threshold → deactivate HnR warnings.
        if ($hnrWarn === 0 || $count < $hnrWarn) {
            DB::run(
                "UPDATE warnings SET active = 'no'
                 WHERE userid = ? AND type = 'HnR' AND active = 'yes'",
                [$uid]
            );
        }

        self::applyWarningLadder($uid);
    }

    // =========================================================================
    // 6. Ratio warnings
    // =========================================================================

    /**
     * Issue / clear automatic ratio warnings.
     *
     * Issue when: downloaded ≥ min gigs, ratio below min, not already ratiowarned.
     * Clear when: ratio recovers above min.
     */
    public static function ratioWarn(): void
    {
        if (!(CONFIG['RATIOWARNENABLE'] ?? false)) {
            return;
        }

        $minGigs    = (float) (CONFIG['RATIOWARN_MINGIGS'] ?? 4);
        $minRatio   = (float) (CONFIG['RATIOWARNMINRATIO'] ?? 0.4);
        $days       = max(1, (int) (CONFIG['RATIOWARN_DAYSTOWARN'] ?? 14));
        $downloaded = $minGigs * 1024 * 1024 * 1024;
        $nowDate    = (string) (date('Y-m-d H:i:s') ?? date('Y-m-d H:i:s'));
        $expire     = date('Y-m-d H:i:s', (int) (time() ?? time()) + 86400 * $days);
        $excluded   = CONFIG['RATIOWARN_EXCLUDED'] ?? [];

        // ---- Issue new warnings ----
        $sql = "SELECT id, username FROM users
                WHERE enabled = 'yes'
                  AND ratiowarned = 'no'
                  AND downloaded >= ?
                  AND downloaded > 0
                  AND uploaded / downloaded < ?";
        $params = [$downloaded, $minRatio];

        if (!empty($excluded)) {
            $ph = implode(',', array_fill(0, count($excluded), '?'));
            $sql .= " AND class NOT IN ($ph)";
            $params = array_merge($params, $excluded);
        }

        $toWarn = DB::run($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
        $reason = __("Auto ratio warning: ratio below %d. Improve within %d days", $minRatio, $days);

        foreach ($toWarn as $u) {
            $uid = (int) $u['id'];
            if ($uid < 1) {
                continue;
            }

            DB::run(
                "INSERT INTO warnings (userid, reason, added, expiry, warnedby, type, active)
                 VALUES (?, ?, ?, ?, 0, 'Poor Ratio', 'yes')",
                [$uid, $reason, $nowDate, $expire]
            );

            DB::run("UPDATE users SET ratiowarned = 'yes' WHERE id = ?", [$uid]);

            if (!empty(CONFIG['RATIOWARN_STOP_DL'])) {
                DB::run("UPDATE users SET downloadbanned = 'yes' WHERE id = ?", [$uid]);
            }

            MessagesHelper::newinsert([
                'sender'   => 0,
                'receiver' => $uid,
                'added'    => $nowDate,
                'subject'  => __('Ratio Warning'),
                'msg'      => $reason . "\nExpiry: " . $expire,
                'unread'   => 'yes',
                'location' => 'in',
            ]);

            self::applyWarningLadder($uid);
        }

        // ---- Clear when ratio recovers ----
        $cleared = DB::run(
            "SELECT id FROM users
             WHERE ratiowarned = 'yes'
               AND enabled = 'yes'
               AND downloaded > 0
               AND uploaded / downloaded >= ?",
            [$minRatio]
        )->fetchAll(PDO::FETCH_COLUMN);

        foreach ($cleared as $uid) {
            $uid = (int) $uid;
            if ($uid < 1) {
                continue;
            }

            DB::run(
                "UPDATE warnings SET active = 'no'
                 WHERE userid = ? AND type = 'Poor Ratio' AND active = 'yes'",
                [$uid]
            );

            MessagesHelper::newinsert([
                'sender'   => 0,
                'receiver' => $uid,
                'added'    => $nowDate,
                'subject'  => __('Ratio Warning Cleared'),
                'msg'      => __('Your ratio has recovered. The ratio warning has been removed'),
                'unread'   => 'yes',
                'location' => 'in',
            ]);

            self::applyWarningLadder($uid);
        }
    }

    // =========================================================================
    // 7. Expired warnings
    // =========================================================================

    /**
     * Deactivate expired warnings and handle HnR no-improvement disables.
     *
     * Poor Ratio warnings are NOT auto-expired here (cleared only when ratio recovers).
     */
    public static function expiredWarn(): void
    {
        $nowDate = (string) (date('Y-m-d H:i:s') ?? date('Y-m-d H:i:s'));
        $timenow = (int) (time() ?? time());

        // Deactivate expired non-ratio warnings.
        DB::run(
            "UPDATE warnings
             SET active = 'no'
             WHERE active = 'yes'
               AND type <> 'Poor Ratio'
               AND expiry < ?",
            [$nowDate]
        );

        // HnR: warning expired, still has active HnRs, no active HnR warning → disable.
        $stale = DB::run(
            "SELECT DISTINCT u.id, u.username, u.modcomment
             FROM users u
             INNER JOIN snatched s
                 ON s.uid = u.id AND s.hnr = 'yes' AND s.done = 'no'
             INNER JOIN warnings w
                 ON w.userid = u.id
                AND w.type = 'HnR'
                AND w.active = 'no'
                AND w.expiry < ?
                AND w.expiry > ?
             WHERE u.enabled = 'yes'
               AND NOT EXISTS (
                   SELECT 1 FROM warnings w2
                   WHERE w2.userid = u.id AND w2.type = 'HnR' AND w2.active = 'yes'
               )",
            [
                $nowDate,
                date('Y-m-d H:i:s', $timenow - 86400 * 2), // only recently expired window
            ]
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($stale as $row) {
            $uid = (int) $row['id'];
            $mod = date('d/m/Y') . " - Disabled: HnR warning expired with no improvement\n"
                . (string) ($row['modcomment'] ?? '');

            DB::run(
                "UPDATE users SET enabled = 'no', modcomment = ? WHERE id = ?",
                [$mod, $uid]
            );

            MessagesHelper::newinsert([
                'sender'   => 0,
                'receiver' => $uid,
                'added'    => $nowDate,
                'subject'  => __('Account Disabled'),
                'msg'      => __('Your Hit & Run warning expired without improvement. Account disabled'),
                'unread'   => 'yes',
                'location' => 'in',
            ]);

            LogsHelper::write(
                "User #{$uid} ({$row['username']}) disabled – HnR no improvement after expiry"
            );
        }

        // Sync flags for users whose warnings expired in the last day.
        $affected = DB::run(
            "SELECT DISTINCT userid FROM warnings WHERE active = 'no' AND expiry >= ? AND expiry < ?",
            [
                date('Y-m-d H:i:s', $timenow - 86400),
                $nowDate,
            ]
        )->fetchAll(PDO::FETCH_COLUMN);

        foreach ($affected as $uid) {
            self::applyWarningLadder((int) $uid);
        }

        // Safety: clear warned when no active warnings left.
        DB::run(
            "UPDATE users u
             SET warned = 'no'
             WHERE warned = 'yes'
               AND NOT EXISTS (
                   SELECT 1 FROM warnings w WHERE w.userid = u.id AND w.active = 'yes'
               )"
        );

        DB::run(
            "UPDATE users u
             SET ratiowarned = 'no'
             WHERE ratiowarned = 'yes'
               AND NOT EXISTS (
                   SELECT 1 FROM warnings w
                   WHERE w.userid = u.id AND w.type = 'Poor Ratio' AND w.active = 'yes'
               )"
        );
    }

    /**
     * Ensure warned='yes' for anyone with at least one active warning.
     */
    public static function isWarned(): void
    {
        DB::run(
            "UPDATE users SET warned = 'yes'
             WHERE warned = 'no'
               AND id IN (SELECT userid FROM warnings WHERE active = 'yes')"
        );
    }

    // =========================================================================
    // 8. Hit & Run
    // =========================================================================

    /**
     * Hit & Run mark / cure / thresholds.
     *
     * Mark when:
     *   - Actual downloaded bytes > 0.
     *   - Required seed time has not been reached.
     *   - Grace period has expired.
     *   - No active peer exists for this user/torrent.
     *   - Optional minimum ratio condition is met.
     *
     * Completion is NOT required.
     *
     * Cure when:
     *   - Required seed time has been reached; OR
     *   - Optional ratio requirement has recovered.
     *
     * Thresholds:
     *   HNR_WARN     = warning threshold
     *   HNR_STOP_DL  = download restriction threshold
     *   HNR_BAN      = account disable threshold
     */
    public static function hitAndRun(): void
    {
        if (empty(CONFIG['HNR_ENABLED'])) {
            return;
        }

        $timenow  = time();
        $seedtime = max(0, (int) (CONFIG['HNR_SEEDTIME'] ?? 172800));
        $grace    = max(0, (int) (CONFIG['HNR_GRACE_HOURS'] ?? 6)) * 3600;

        $minRatio = max(0, (float) (CONFIG['HNR_MIN_RATIO'] ?? 0));

        $warnDays = max(0, (int) (CONFIG['HNR_WARN_DAYS'] ?? 3));
        $hnrWarn  = max(0, (int) (CONFIG['HNR_WARN'] ?? 3));
        $hnrBan   = max(0, (int) (CONFIG['HNR_BAN'] ?? 10));
        $hnrStop  = max(0, (int) (CONFIG['HNR_STOP_DL'] ?? 5));

        $nowDate = date('Y-m-d H:i:s');
        $expire  = date('Y-m-d H:i:s', $timenow + (86400 * 30));

        // Use the same peer timeout as the announce endpoint.
        $interval = max(300, (int) (CONFIG['ANNOUNCEINTERVAL'] ?? 600));
        $peerTimeout = $interval * 2;

        $activeSince = date(
            'Y-m-d H:i:s',
            $timenow - $peerTimeout
        );

        $graceSince = $timenow - $grace;

        // ---------------------------------------------------------------------
        // 1. Mark HnR
        // ---------------------------------------------------------------------

        // IMPORTANT:
        // - No completed='1' requirement.
        // - Must have actual downloaded bytes.
        // - Any active peer prevents marking, including active leechers.
        // - Seed time is accumulated in seconds.
        // - Grace is measured from last announce/activity.
        //
        // upload_time is currently the last activity timestamp.

        $sql = "UPDATE snatched s
            SET s.hnr = 'yes',
                s.done = 'no',
                s.hitrun = IF(s.hitrun IS NULL, NOW(), s.hitrun),
                s.hitrunwarn = IF(
                    s.hitrunwarn = 'no',
                    'pending',
                    s.hitrunwarn
                )
            WHERE s.download > 0
              AND s.hnr = 'no'
              AND s.done = 'no'
              AND s.last_time < ?
              AND NOT EXISTS (
                  SELECT 1
                  FROM peers p
                  WHERE p.torrent = s.tid
                    AND p.userid = s.uid
                    AND p.last_action >= ?
              )
              AND (
                    (s.upload_time > 0 AND s.upload_time < ?)
                 OR (s.upload_time = 0 AND s.start_time > 0 AND s.start_time < ?)
              )";

        $params = [
            $seedtime,
            $activeSince,
            $graceSince,
            $graceSince,
        ];

        // Optional minimum ratio requirement.
        if ($minRatio > 0) {
            $sql .= ' AND (s.upload / s.download) < ?';
            $params[] = $minRatio;
        }

        DB::run($sql, $params);

        // ---------------------------------------------------------------------
        // 2. Cure by ratio (optional)
        // ---------------------------------------------------------------------

        if ($minRatio > 0) {
            DB::run(
                "UPDATE snatched
             SET hnr = 'no',
                 done = 'yes',
                 hitrun = NULL,
                 hitrunwarn = 'no'
             WHERE hnr = 'yes'
               AND done = 'no'
               AND download > 0
               AND (upload / download) >= ?",
                [$minRatio]
            );
        }

        // ---------------------------------------------------------------------
        // 3. Cure by seed time
        // ---------------------------------------------------------------------

        DB::run(
            "UPDATE snatched
         SET hnr = 'no',
             done = 'yes',
             hitrun = NULL,
             hitrunwarn = 'no'
         WHERE hnr = 'yes'
           AND done = 'no'
           AND last_time >= ?",
            [$seedtime]
        );

        // ---------------------------------------------------------------------
        // 4. Pending → yes after warning days
        // ---------------------------------------------------------------------

        if ($warnDays > 0) {
            DB::run(
                "UPDATE snatched
             SET hitrunwarn = 'yes'
             WHERE hnr = 'yes'
               AND done = 'no'
               AND hitrunwarn = 'pending'
               AND hitrun IS NOT NULL
               AND hitrun < (NOW() - INTERVAL ? DAY)",
                [$warnDays]
            );
        }

        // ---------------------------------------------------------------------
        // 5. Collect affected users
        // ---------------------------------------------------------------------

        $uids = DB::run(
            "SELECT DISTINCT uid
         FROM snatched
         WHERE hnr = 'yes'
           AND done = 'no'"
        )->fetchAll(PDO::FETCH_COLUMN);

        $extra = DB::run(
            "SELECT DISTINCT userid
         FROM warnings
         WHERE type = 'HnR'
           AND active = 'yes'"
        )->fetchAll(PDO::FETCH_COLUMN);

        $uids = array_unique(array_merge(
            array_map('intval', $uids),
            array_map('intval', $extra)
        ));

        // ---------------------------------------------------------------------
        // 6. Per-user thresholds
        // ---------------------------------------------------------------------

        foreach ($uids as $uid) {

            $uid = (int) $uid;

            if ($uid < 1) {
                continue;
            }

            $count = (int) DB::run(
                "SELECT COUNT(*)
             FROM snatched
             WHERE uid = ?
               AND hnr = 'yes'
               AND done = 'no'",
                [$uid]
            )->fetchColumn();

            $user = DB::run(
                "SELECT username, enabled, downloadbanned, modcomment
             FROM users
             WHERE id = ?
             LIMIT 1",
                [$uid]
            )->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                continue;
            }

            $hasHnrWarning = (int) DB::run(
                "SELECT COUNT(*)
             FROM warnings
             WHERE userid = ?
               AND type = 'HnR'
               AND active = 'yes'",
                [$uid]
            )->fetchColumn() > 0;

            // -------------------------------------------------------------
            // Issue HnR warning
            // -------------------------------------------------------------

            if (
                $hnrWarn > 0
                && $count >= $hnrWarn
                && !$hasHnrWarning
                && ($user['enabled'] ?? '') === 'yes'
            ) {

                $reason = __(
                    "Hit & Run warning: %d active Hit & Run(s). Seed or trade within 30 days.",
                    $count
                );

                DB::run(
                    "INSERT INTO warnings
                    (userid, reason, added, expiry, warnedby, type, active)
                 VALUES (?, ?, ?, ?, 0, 'HnR', 'yes')",
                    [$uid, $reason, $nowDate, $expire]
                );

                DB::run(
                    "UPDATE snatched
                 SET hitrunwarn = 'yes'
                 WHERE uid = ?
                   AND hnr = 'yes'
                   AND done = 'no'",
                    [$uid]
                );

                MessagesHelper::newinsert([
                    'sender'   => 0,
                    'receiver' => $uid,
                    'added'    => $nowDate,
                    'subject'  => 'Hit & Run Warning',
                    'msg'      => $reason . "\nExpiry: " . $expire,
                    'unread'   => 'yes',
                    'location' => 'in',
                ]);
            }

            // -------------------------------------------------------------
            // Clear HnR warning when below threshold.
            // Also clear existing HnR warnings if the feature is disabled
            // through HNR_WARN = 0.
            // -------------------------------------------------------------

            if (
                $hasHnrWarning
                && ($hnrWarn === 0 || $count < $hnrWarn)
            ) {

                DB::run(
                    "UPDATE warnings
                 SET active = 'no'
                 WHERE userid = ?
                   AND type = 'HnR'
                   AND active = 'yes'",
                    [$uid]
                );

                MessagesHelper::newinsert([
                    'sender'   => 0,
                    'receiver' => $uid,
                    'added'    => $nowDate,
                    'subject'  => __('Hit & Run Warning Removed'),
                    'msg'      => __(
                        "Hit & Run count is now %d. Warning cleared.",
                        $count
                    ),
                    'unread'   => 'yes',
                    'location' => 'in',
                ]);
            }

            // -------------------------------------------------------------
            // Download restriction notification
            // -------------------------------------------------------------

            if (
                $hnrStop > 0
                && $count >= $hnrStop
                && ($user['downloadbanned'] ?? '') !== 'yes'
            ) {

                MessagesHelper::newinsert([
                    'sender'   => 0,
                    'receiver' => $uid,
                    'added'    => $nowDate,
                    'subject'  => __('Download Banned'),
                    'msg'      => __(
                        "Too many active Hit & Runs (%d). Download access has been restricted. Contact staff if you believe this restriction should be lifted.",
                        $count
                    ),
                    'unread'   => 'yes',
                    'location' => 'in',
                ]);
            }

            // -------------------------------------------------------------
            // Full account disable
            // -------------------------------------------------------------

            if (
                $hnrBan > 0
                && $count >= $hnrBan
                && ($user['enabled'] ?? '') === 'yes'
            ) {

                $mod = date('d/m/Y')
                    . " - Disabled for {$count} H&R.\n"
                    . (string) ($user['modcomment'] ?? '');

                DB::run(
                    "UPDATE users
                 SET enabled = 'no',
                     modcomment = ?
                 WHERE id = ?",
                    [$mod, $uid]
                );

                DB::run(
                    "UPDATE warnings
                 SET active = 'no'
                 WHERE userid = ?
                   AND type = 'HnR'
                   AND active = 'yes'",
                    [$uid]
                );

                MessagesHelper::newinsert([
                    'sender'   => 0,
                    'receiver' => $uid,
                    'added'    => $nowDate,
                    'subject'  => __('Account Disabled'),
                    'msg'      => __(
                        "Your account has been disabled after reaching %d active Hit & Runs.",
                        $count
                    ),
                    'unread'   => 'yes',
                    'location' => 'in',
                ]);

                LogsHelper::write(
                    "Member #{$uid} ({$user['username']}) disabled for {$count} H&R."
                );
            }

            // -------------------------------------------------------------
            // Sync downloadbanned / warned / ratiowarned.
            // -------------------------------------------------------------

            self::applyWarningLadder($uid);
        }
    }
}
