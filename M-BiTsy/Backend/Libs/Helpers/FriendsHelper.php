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
 * Friend / enemy list helpers for profile pages.
 *
 * Table: friends (userid, friendid, friend)
 * where friend is 'friend' | 'enemy'.
 */
class FriendsHelper
{
    // =========================================================================
    // 1. Status
    // =========================================================================

    /**
     * Current relation from $userId toward $targetId.
     *
     * @return 'friend'|'enemy'|''
     */
    public static function status(int $userId, int $targetId): string
    {
        if ($userId < 1 || $targetId < 1 || $userId === $targetId) {
            return '';
        }

        $row = DB::run(
            'SELECT friend FROM friends WHERE userid = ? AND friendid = ? LIMIT 1',
            [$userId, $targetId]
        )->fetch(PDO::FETCH_ASSOC);

        $status = (string) ($row['friend'] ?? '');

        return in_array($status, ['friend', 'enemy'], true) ? $status : '';
    }

    // =========================================================================
    // 2. UI
    // =========================================================================

    /**
     * Profile action buttons: add/remove friend, block/unblock.
     * Empty string for guests or viewing your own profile.
     */
    public static function actionButtons(int $targetId): string
    {
        if (!Auth::check() || $targetId < 1) {
            return '';
        }

        $uid = Auth::id();

        if ($uid < 1 || $uid === $targetId) {
            return '';
        }

        $status = self::status($uid, $targetId);
        $html   = '<span class="friend-btns">';

        // Friend toggle.
        if ($status === 'friend') {
            $html .= '<a class="ttbtn" href="' . e(url('friend/submit/' . $targetId . '/friend/1')) . '">'
                   . e(__('Remove friend'))
                   . '</a> ';
        } else {
            $html .= '<a class="ttbtn" href="' . e(url('friend/submit/' . $targetId . '/friend')) . '">'
                   . e(__('Add friend'))
                   . '</a> ';
        }

        // Block toggle.
        if ($status === 'enemy') {
            $html .= '<a class="ttbtn" href="' . e(url('friend/submit/' . $targetId . '/enemy/1')) . '">'
                   . e(__('Unblock'))
                   . '</a>';
        } else {
            $html .= '<a class="ttbtn" href="' . e(url('friend/submit/' . $targetId . '/enemy')) . '">'
                   . e(__('Block'))
                   . '</a>';
        }

        return $html . '</span>';
    }
}