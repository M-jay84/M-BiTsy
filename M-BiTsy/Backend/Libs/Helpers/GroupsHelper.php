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
 * Group / rank lookups (display names, levels).
 */
class GroupsHelper
{
    // =========================================================================
    // 1. Levels for a CSV of group ids
    // =========================================================================

    /**
     * Levels for a CSV list of group_ids.
     * Example: fetchlevel('1,5,7')
     *
     * @return list<array{level: string}>
     */
    public static function fetchlevel(string $idsCsv): array
    {
        $idList = array_values(array_filter(
            array_map(static fn (string $v): int => (int) $v, explode(',', $idsCsv)),
            static fn (int $id): bool => $id > 0
        ));

        if ($idList === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($idList), '?'));

        return DB::run(
            "SELECT DISTINCT level FROM `groups` WHERE group_id IN ($placeholders)",
            $idList
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // =========================================================================
    // 2. Single rank name
    // =========================================================================

    /**
     * Human-readable rank name for a class / group_id.
     */
    public static function GetUserClassName(int $groupId): string
    {
        if ($groupId < 1) {
            return '';
        }

        $row = DB::run(
            'SELECT level FROM `groups` WHERE group_id = ? LIMIT 1',
            [$groupId]
        )->fetch(PDO::FETCH_ASSOC);

        return (string) ($row['level'] ?? '');
    }
}