<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\Auth;
use Backend\Libs\DB;
use PDO;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Peer list pages: by torrent, by user (seeding/leeching), or all (admin).
 *
 * Modes:
 *   torrent   — peers for one torrent id
 *   admin     — all peers (staff overview)
 *   seeding   — torrents a user is seeding
 *   leeching  — torrents a user is leeching
 *
 * Permission checks:
 *   - seeding/leeching: view_users (or self / staff)
 *   - torrent:          view_torrents (or self / staff)
 *
 * @return array{
 *   stmt: list<array<string, mixed>>,
 *   pager: string,
 *   count: int,
 *   title: string,
 *   user: array<string, mixed>
 * }
 */
class PeersHelper
{
    /**
     * @param string $type            torrent | admin | seeding | leeching
     * @param int    $id              torrent id or user id depending on $type
     * @param object $current_user    Auth::user() object
     * @param string $paginationPath  Optional relative path for pager links
     */
    public static function getPeers(
        string $type,
        int $id,
        object $current_user,
        string $paginationPath = ''
    ): array {
        $user   = [];
        $title  = __('Peers');
        $where  = '1=0'; // safe default — no rows until a mode matches
        $values = [];

        $viewerId = (int) ($current_user->id ?? 0);

        // -----------------------------------------------------------------
        // Permission: user-based lists (seeding / leeching)
        // -----------------------------------------------------------------
        if (in_array($type, ['seeding', 'leeching'], true) && $id > 0) {
            $user = DB::run(
                'SELECT id, username, privacy FROM users WHERE id = ? LIMIT 1',
                [$id]
            )->fetch(PDO::FETCH_ASSOC) ?: [];

            // Only the member themselves, staff, or users with view_users may look.
            if (
                ($current_user->view_users ?? '') !== 'yes'
                && $viewerId !== $id
                && Auth::isStaff() === false
            ) {
                redirect('home', __('No permission to view users'), 'info');
            }
        }

        // -----------------------------------------------------------------
        // Build WHERE + title per mode
        // -----------------------------------------------------------------
        if ($type === 'torrent') {
            if (
                ($current_user->view_torrents ?? $current_user->torrents ?? '') === 'no'
                && $viewerId !== $id
                && Auth::isStaff() === false
            ) {
                redirect('home', __('No torrent found'), 'info');
            }

            $where  = 'peers.torrent = ?';
            $values = [$id];
            $name   = (string) DB::run(
                'SELECT name FROM torrents WHERE id = ? LIMIT 1',
                [$id]
            )->fetchColumn();
            $title = __('Peers details for Torrent %s', $name);

        } elseif ($type === 'admin') {
            $where  = 'torrents.id > ?';
            $values = [0];
            $title  = __('Peers');

        } elseif ($type === 'seeding') {
            $where  = "peers.userid = ? AND peers.seeder = 'yes'";
            $values = [$id];
            $title  = __('Seeding details for User %s', coloredname($id));

        } elseif ($type === 'leeching') {
            $where  = "peers.userid = ? AND peers.seeder = 'no'";
            $values = [$id];
            $title  = __('Leeching details for User %s', coloredname($id));
        }

        // -----------------------------------------------------------------
        // Count + page
        // -----------------------------------------------------------------
        $count = (int) DB::run(
            "SELECT COUNT(*) FROM peers
             LEFT JOIN torrents ON peers.torrent = torrents.id
             LEFT JOIN categories ON torrents.category = categories.id
             WHERE {$where}",
            $values
        )->fetchColumn();

        $pageUrl = $paginationPath !== ''
            ? url($paginationPath)
            : url("peers/view/{$type}/{$id}?");

        [$pager, $limit] = pagination(25, $count, $pageUrl);

        // -----------------------------------------------------------------
        // Result set
        // -----------------------------------------------------------------
        $stmt = DB::run(
            "SELECT
                peers.id AS pid, peers.torrent, peers.peer_id, peers.ip, peers.port,
                peers.uploaded, peers.downloaded, peers.to_go, peers.seeder, peers.started,
                peers.last_action, peers.connectable, peers.client, peers.userid, peers.passkey,
                torrents.info_hash, torrents.name, torrents.size, torrents.visible,
                torrents.owner, torrents.freeleech, torrents.vip, torrents.seeders, torrents.leechers,
                torrents.category, categories.name AS cat_name, categories.parent_cat AS cat_parent
             FROM peers
             LEFT JOIN torrents ON peers.torrent = torrents.id
             LEFT JOIN categories ON torrents.category = categories.id
             WHERE {$where}
             ORDER BY peers.last_action DESC
             {$limit}",
            $values
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'stmt'  => $stmt ?: [],
            'pager' => $pager,
            'count' => $count,
            'title' => $title,
            'user'  => $user,
        ];
    }
}