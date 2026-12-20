<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bulk actions from staff user search.
 *
 * Form action values:
 *   enable | disable | ban | unban
 *   warn | unwarn
 *   downloadban | undownloadban
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\CleanupHelper;
use Backend\Libs\Helpers\LogsHelper;
use Backend\Libs\Helpers\MessagesHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('users/search', __('Invalid Request'), 'info');
}

$action  = (string) post('action', '');
$comment = trim((string) post('comment', ''));
$ids     = input_multi_ids('ids');

if ($ids === '') {
    redirect('users/search', __('Nothing Selected'), 'info');
}

$allowed = [
    'enable',
    'disable',
    'ban',
    'unban',
    'warn',
    'unwarn',
    'downloadban',
    'undownloadban',
];

if (!in_array($action, $allowed, true)) {
    redirect('users/search', __('Action Failed'), 'info');
}

// Prevent staff from acting on themselves
$staffId = (int) (Auth::user()->id ?? 0);

$staff        = Auth::user()->username ?? 'Staff';
$nowDate      = date('Y-m-d H:i:s') ?? date('Y-m-d H:i:s');
$expire       = date('Y-m-d H:i:s', (int) (time() ?? time()) + 86400 * 30);
$date         = date('Y-m-d');

switch ($action) {

    // ------------------------------------------------------------------
    // Account enable / disable
    // ------------------------------------------------------------------
    case 'enable':
        DB::run(
            "UPDATE users SET enabled = 'yes' WHERE id IN ($ids)",
        );
        LogsHelper::write("$staff enabled users: " . $ids);
        break;

    case 'disable':
        DB::run(
            "UPDATE users SET enabled = 'no' WHERE id IN ($ids)"
        );
        LogsHelper::write("$staff disabled users: " . $ids);
        break;

    // ------------------------------------------------------------------
    // Account ban / unban (disable with reason + PM)
    // ------------------------------------------------------------------
    case 'ban':
        if ($comment === '') {
            redirect('users/search', __('Missing Form Data'), 'info');
        }

        foreach ([$ids] as $uid) {
            MessagesHelper::newinsert([
                'sender'   => 0,
                'receiver' => $uid,
                'added'    => $nowDate,
                'subject'  => __('Account Banned'),
                'msg'      => __('You Have Been Banned') . ': ' . $comment,
                'unread'   => 'yes',
                'location' => 'in',
            ]);
        }

        $mod = "$date - Banned by $staff.\nReason: $comment\n";

        DB::run(
            "UPDATE users
             SET enabled = 'no',
                 modcomment = CONCAT(?, IFNULL(modcomment, ''))
             WHERE id IN ($ids)",
            [$mod]
        );

        LogsHelper::write("$staff banned users: " . $ids . " – $comment");
        break;

    case 'unban':
        foreach ([$ids] as $uid) {
            MessagesHelper::newinsert([
                'sender'   => 0,
                'receiver' => $uid,
                'added'    => $nowDate,
                'subject'  => __('Account Unbanned'),
                'msg'      => __('You Have Been Unbanned'),
                'unread'   => 'yes',
                'location' => 'in',
            ]);
        }

        $mod = "$date - Unbanned by $staff\n";

        DB::run(
            "UPDATE users
             SET enabled = 'yes',
                 modcomment = CONCAT(?, IFNULL(modcomment, ''))
             WHERE id IN ($ids)",
           [$mod]
        );

        LogsHelper::write("$staff unbanned users: " . $ids);
        break;

    // ------------------------------------------------------------------
    // Warnings (ladder: WARN_DLBAN_COUNT / WARN_BAN_COUNT)
    // ------------------------------------------------------------------
    case 'warn':
        if ($comment === '') {
            redirect('users/search', __('Missing Form Data'), 'info');
        }

        foreach ([$ids] as $uid) {
            DB::run(
                "INSERT INTO warnings (userid, reason, added, expiry, warnedby, type, active)
                 VALUES (?, ?, ?, ?, ?, 'Manual', 'yes')",
                [$uid, $comment, $nowDate, $expire, $staffId]
            );

            MessagesHelper::newinsert([
                'sender'   => 0,
                'receiver' => $uid,
                'added'    => $nowDate,
                'subject'  => __('New Warning'),
                'msg'      => __('You Have Received Warning') . ': ' . $comment
                    . "\n\nExpires: " . $expire,
                'unread'   => 'yes',
                'location' => 'in',
            ]);

            // Sets warned, may set downloadbanned / disable via config
            CleanupHelper::applyWarningLadder(intval($uid));
        }

        $mod = "$date - Warned by $staff.\nReason: $comment\n";
        DB::run(
            "UPDATE users
             SET modcomment = CONCAT(?, IFNULL(modcomment, ''))
             WHERE id IN ($ids)",
            [$mod]
        );

        LogsHelper::write("$staff warned users: " . $ids . " – $comment");
        break;

    case 'unwarn':
        DB::run(
            "UPDATE warnings SET active = 'no'
             WHERE active = 'yes' AND userid IN ($ids)"
        );

        $mod = "$date - " . __('Warning Removed') . " by $staff\n";
        DB::run(
            "UPDATE users
             SET modcomment = CONCAT(?, IFNULL(modcomment, ''))
             WHERE id IN ($ids)",
            [$mod] 
        );

        foreach ([$ids] as $uid) {
            CleanupHelper::applyWarningLadder(intval($uid));

            MessagesHelper::newinsert([
                'sender'   => 0,
                'receiver' => $uid,
                'added'    => $nowDate,
                'subject'  => __('Warning Removed'),
                'msg'      => __('Warning Removed Msg'),
                'unread'   => 'yes',
                'location' => 'in',
            ]);
        }

        LogsHelper::write("$staff removed warnings from users: " . $ids);
        break;

    // ------------------------------------------------------------------
    // Download ban / unban (users.downloadbanned)
    // ------------------------------------------------------------------
    case 'downloadban':
        DB::run(
            "UPDATE users SET downloadbanned = 'yes' WHERE id IN ($ids)"
        );

        foreach ([$ids] as $uid) {
            MessagesHelper::newinsert([
                'sender'   => 0,
                'receiver' => $uid,
                'added'    => $nowDate,
                'subject'  => 'Download Banned',
                'msg'      => $comment !== ''
                    ? 'Your download privilege has been removed. Reason: ' . $comment
                    : 'Your download privilege has been removed by staff.',
                'unread'   => 'yes',
                'location' => 'in',
            ]);
        }

        if ($comment !== '') {
            $mod = "$date - Download banned by $staff.\nReason: $comment\n";
            DB::run(
                "UPDATE users
                 SET modcomment = CONCAT(?, IFNULL(modcomment, ''))
                 WHERE id IN ($ids)",
                [$mod]
            );
        }

        LogsHelper::write(
            "$staff download-banned users: " . $ids
            . ($comment !== '' ? " – $comment" : '')
        );
        break;

    case 'undownloadban':
        DB::run(
            "UPDATE users SET downloadbanned = 'no' WHERE id IN ($ids)"
        );

        foreach ([$ids] as $uid) {
            MessagesHelper::newinsert([
                'sender'   => 0,
                'receiver' => $uid,
                'added'    => $nowDate,
                'subject'  => 'Download Ban Lifted',
                'msg'      => 'Your download privilege has been restored by staff.',
                'unread'   => 'yes',
                'location' => 'in',
            ]);
        }

        $mod = "$date - Download ban lifted by $staff\n";
        DB::run(
            "UPDATE users
             SET modcomment = CONCAT(?, IFNULL(modcomment, ''))
             WHERE id IN ($ids)",
            [$mod]
        );

        LogsHelper::write("$staff lifted download ban for users: " . $ids);
        break;
}

redirect('users/search', __('Success'), 'success');