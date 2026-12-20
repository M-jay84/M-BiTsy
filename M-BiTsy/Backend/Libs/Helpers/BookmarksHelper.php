<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\Auth;
use Backend\Libs\DB;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * User bookmarks (torrents, and other types via $type).
 *
 * Table: bookmarks (userid, targetid, type)
 */
class BookmarksHelper
{
    // =========================================================================
    // 1. Query
    // =========================================================================

    /**
     * Whether $userId has bookmarked $targetId of the given type.
     */
    public static function isBookmarked(int $userId, int $targetId, string $type = 'torrent'): bool
    {
        if ($userId < 1 || $targetId < 1 || $type === '') {
            return false;
        }

        return (int) DB::run(
            'SELECT COUNT(*) FROM bookmarks WHERE userid = ? AND targetid = ? AND type = ?',
            [$userId, $targetId, $type]
        )->fetchColumn() > 0;
    }

    // =========================================================================
    // 2. UI
    // =========================================================================

    /**
     * HTML toggle link, or empty string when the visitor cannot bookmark.
     *
     * Shows “Bookmark” or “Remove Bookmark” depending on current state.
     */
    public static function toggleLink(int $targetId, string $type = 'torrent'): string
    {
        if (!Auth::check() || $targetId < 1) {
            return '';
        }

        $uid = Auth::id();

        if ($uid < 1) {
            return '';
        }

        $on = self::isBookmarked($uid, $targetId, $type);

        // bookmark/action/{id}[/type]
        $path = 'bookmark/action/' . $targetId;

        if ($type !== 'torrent' && $type !== '') {
            $path .= '/' . rawurlencode($type);
        }

        $url   = e(url($path));
        $label = $on ? e(__('Remove Bookmark')) : e(__('Bookmark'));
        $icon  = $on ? 'fa-bookmark' : 'fa-bookmark-o';
        $class = $on ? __('bookmarked') : __('bookmark');

        return '<a class="ttbtn ' . $class . '" href="' . $url . '">'
             . '<i class="fa ' . $icon . '" aria-hidden="true"></i> ' . $label
             . '</a>';
    }
}