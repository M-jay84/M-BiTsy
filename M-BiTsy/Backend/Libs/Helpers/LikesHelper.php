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
 * Like / thanks reactions on torrents, forum posts, comments, users.
 *
 * Table: likes (user, liked, type, reaction)
 * reaction: like | thanks
 * type:     torrent | forum | comment | user
 *
 * Public API:
 *   get()     — counts + current user state
 *   count()   — display count text
 *   button()  — toggle button (or login link for guests)
 */
class LikesHelper
{
    /** Allowed target types. */
    /** @var list<string> */
    private const TYPES = ['torrent', 'forum', 'comment', 'user'];

    /** Allowed reactions. */
    /** @var list<string> */
    private const REACTIONS = ['like', 'thanks'];

    // =========================================================================
    // 1. Data
    // =========================================================================

    /**
     * Counts + current user state for an item (one call).
     *
     * @return array{like: int, thanks: int, liked: bool, thanked: bool}
     */
    public static function get(int $id, string $type): array
    {
        $result = [
            'like'    => 0,
            'thanks'  => 0,
            'liked'   => false,
            'thanked' => false,
        ];

        if ($id < 1 || !in_array($type, self::TYPES, true)) {
            return $result;
        }

        // Aggregate counts
        $rows = DB::run(
            'SELECT reaction, COUNT(*) AS total
             FROM likes
             WHERE liked = ? AND type = ?
             GROUP BY reaction',
            [$id, $type]
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $reaction = (string) ($row['reaction'] ?? '');

            if (isset($result[$reaction])) {
                $result[$reaction] = (int) $row['total'];
            }
        }

        // Current user state (if logged in)
        $userId = Auth::id();

        if ($userId > 0) {
            $userRows = DB::run(
                'SELECT reaction FROM likes WHERE user = ? AND liked = ? AND type = ?',
                [$userId, $id, $type]
            )->fetchAll(PDO::FETCH_ASSOC);

            foreach ($userRows as $row) {
                $reaction = (string) ($row['reaction'] ?? '');

                if ($reaction === 'like') {
                    $result['liked'] = true;
                } elseif ($reaction === 'thanks') {
                    $result['thanked'] = true;
                }
            }
        }

        return $result;
    }

    // =========================================================================
    // 2. Display
    // =========================================================================

    /**
     * Count display text.
     *
     * @param string $reaction  like | thanks
     */
    public static function count(int $id, string $type, string $reaction = 'like'): string
    {
        $data = self::get($id, $type);

        if ($reaction === 'thanks') {
            return '<span class="thanks-count">'
                 . e(__('Thanks') ?: 'Thanks') . ': '
                 . number_format($data['thanks'])
                 . '</span>';
        }

        return '<span class="like-count">♥ ' . number_format($data['like']) . '</span>';
    }

    /**
     * Toggle button for a reaction.
     *
     * Guests:
     *   - like  → login link
     *   - thanks → empty string (members only)
     *
     * @param string $reaction  like | thanks
     */
    public static function button(int $id, string $type, string $reaction = 'like'): string
    {
        if (
            $id < 1
            || !in_array($type, self::TYPES, true)
            || !in_array($reaction, self::REACTIONS, true)
        ) {
            return '';
        }

        // Guests
        if (!Auth::check() || Auth::id() < 1) {
            if ($reaction === 'like') {
                return '<a href="' . e(url('authorise/login')) . '" class="appreciation-login">'
                     . e(__('Login to appreciate'))
                     . '</a>';
            }

            return ''; // no thanks button for guests
        }

        $data = self::get($id, $type);

        if ($reaction === 'like') {
            $active = $data['liked'];
            $action = $active ? 'unlike' : 'like';
            $icon   = $active ? 'fa-heart' : 'fa-heart-o';
            $label  = $active ? __('Unlike') : __('Like');
            $class  = 'like';
        } else {
            $active = $data['thanked'];
            $action = $active ? 'unthanks' : 'thanks';
            $icon   = $active ? 'fa-thumbs-down' : 'fa-thumbs-up';
            $label  = $active ? __('Thanked') : __('Thanks');
            $class  = 'thanks';
        }

        $url = e(url(
            'like/submit/' . $id . '/' . rawurlencode($type) . '/' . rawurlencode($action)
        ));

        return '<form method="post" action="' . $url . '" class="appreciation-form d-inline">'
             . (function_exists('csrf_field') ? csrf_field() : '')
             . '<button type="submit" class="appreciate-button ' . e($class) . '">'
             . '<i class="fa ' . $icon . '"></i> ' . e($label)
             . '</button>'
             . '</form>';
    }
}