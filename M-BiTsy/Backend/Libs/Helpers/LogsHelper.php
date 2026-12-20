<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\DB;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Site activity log (staff actions, deletes, edits, freeleech, etc.).
 *
 * Table: log (added, txt)
 *
 * Typical callers: CleanupHelper, staff controllers, upload/edit flows.
 */
class LogsHelper
{
    /**
     * Append one line to the site log.
     *
     * Empty strings are ignored. Long messages are truncated to 2000 chars
     * so a single row cannot grow unbounded.
     */
    public static function write(string $text): void
    {
        $text = trim($text);

        if ($text === '') {
            return;
        }

        // Keep log rows from growing unbounded.
        if (strlen($text) > 2000) {
            $text = substr($text, 0, 2000) . '…';
        }

        DB::run(
            'INSERT INTO log (added, txt) VALUES (?, ?)',
            [
                date('Y-m-d H:i:s') ?? date('Y-m-d H:i:s'),
                $text,
            ]
        );
    }
}