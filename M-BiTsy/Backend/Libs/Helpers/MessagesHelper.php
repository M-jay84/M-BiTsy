<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\DB;
use Backend\Libs\TTMail;
use PDO;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Private messages: insert row + optional email notify.
 *
 * Expected $data keys:
 *   sender, receiver, added, subject, msg, unread, location, history
 *
 * Email is sent only when the receiver has [pm] in their notifs string
 * and a valid email address on file.
 */
class MessagesHelper
{
    /**
     * Insert a PM, then email the receiver if they opted in ([pm] in notifs).
     *
     * @param array<string, mixed> $data
     */
    public static function newinsert(array $data): void
    {
        $sender   = (int) ($data['sender'] ?? 0);
        $receiver = (int) ($data['receiver'] ?? 0);

        // System messages use sender = 0; receiver must always be a real user.
        if ($receiver < 1) {
            return;
        }

        DB::run(
            'INSERT INTO messages (sender, receiver, added, subject, msg, unread, location, history)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $sender,
                $receiver,
                (string) ($data['added'] ?? (date('Y-m-d H:i:s') ?? date('Y-m-d H:i:s'))),
                (string) ($data['subject'] ?? ''),
                (string) ($data['msg'] ?? ''),
                (string) ($data['unread'] ?? 'yes'),
                (string) ($data['location'] ?? 'in'),
                (int) ($data['history'] ?? 0),
            ]
        );

        // Optional email notification.
        $user = DB::run(
            'SELECT id, username, acceptpms, notifs, email FROM users WHERE id = ? LIMIT 1',
            [$receiver]
        )->fetch(PDO::FETCH_ASSOC);

        if (
            !is_array($user)
            || empty($user['email'])
            || !str_contains((string) ($user['notifs'] ?? ''), '[pm]')
        ) {
            return;
        }

        (new TTMail())->sendTemplate(
            (string) $user['email'],
            __('You received a new PM'),
            __('New message notification'),
            [
                'username' => (string) ($user['username'] ?? ''),
            ]
        );
    }
}