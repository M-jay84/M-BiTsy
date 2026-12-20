<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Adds one or more bans.
 *
 * Accepts multi-line input in the "first" field (up to 500 lines).
 * Supports:
 *   - IP (single, CIDR, or start-end range)
 *   - username
 *   - email
 *   - domain
 *
 * All entries are validated before any insert occurs.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('ban/admin', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Input
// ------------------------------------------------------------------
$type     = input_string('type');
$comment  = trim(input_string('comment'));
$rawFirst = trim((string) ($_POST['first'] ?? ''));
$rawLast  = trim(input_string('last'));

$allowedTypes = ['ip', 'username', 'email', 'domain'];

if (
    !in_array($type, $allowedTypes, true) ||
    $rawFirst === '' ||
    $comment === '' ||
    strlen($comment) > 200
) {
    redirect('ban/admin', __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Split multi-line input
// ------------------------------------------------------------------
$lines = preg_split('/\R/u', $rawFirst);

if ($lines === false || count($lines) > 500) {
    redirect('ban/admin/' . $type, __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Validate each entry according to type
// ------------------------------------------------------------------
$entries = [];

foreach ($lines as $line) {
    $value = trim($line);

    if ($value === '') {
        continue;
    }

    $last = null;

    if ($type === 'ip') {
        // Allow "start - end" ranges on individual lines
        if (preg_match('/^(.+?)\s+-\s+(.+)$/', $value, $matches)) {
            // Global "last" field cannot be mixed with per-line ranges
            if ($rawLast !== '') {
                redirect('ban/admin/ip', __('Invalid Request'), 'info');
            }

            $value = trim($matches[1]);
            $last  = trim($matches[2]);
        } elseif ($rawLast !== '') {
            // Global end address is only allowed with a single entry
            if (count(array_filter($lines, 'trim')) !== 1) {
                redirect('ban/admin/ip', __('Invalid Request'), 'info');
            }

            $last = $rawLast;
        }

        if ($last !== null) {
            // Validate start/end range
            $startBinary = @inet_pton($value);
            $endBinary   = @inet_pton($last);

            if (
                $startBinary === false ||
                $endBinary === false ||
                strlen($startBinary) !== strlen($endBinary) ||
                strcmp($startBinary, $endBinary) > 0
            ) {
                redirect('ban/admin/ip', __('Invalid Request'), 'info');
            }
        } elseif (str_contains($value, '/')) {
            // Validate CIDR notation
            $parts  = explode('/', $value, 2);
            $binary = @inet_pton($parts[0]);

            if (
                $binary === false ||
                !ctype_digit($parts[1]) ||
                (int) $parts[1] > strlen($binary) * 8
            ) {
                redirect('ban/admin/ip', __('Invalid Request'), 'info');
            }
        } elseif (filter_var($value, FILTER_VALIDATE_IP) === false) {
            redirect('ban/admin/ip', __('Invalid Request'), 'info');
        }
    } elseif ($type === 'username') {
        if (
            strlen($value) > 255 ||
            preg_match('/[\x00-\x1F\x7F]/', $value)
        ) {
            redirect('ban/admin/username', __('Invalid Request'), 'info');
        }
    } elseif ($type === 'email') {
        $value = strtolower($value);

        if (
            strlen($value) > 255 ||
            filter_var($value, FILTER_VALIDATE_EMAIL) === false
        ) {
            redirect('ban/admin/email', __('Invalid Request'), 'info');
        }
    } elseif ($type === 'domain') {
        $value = strtolower(rtrim(ltrim($value, '@'), '.'));

        if (
            strlen($value) > 255 ||
            filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
        ) {
            redirect('ban/admin/domain', __('Invalid Request'), 'info');
        }
    }

    $entries[] = [
        'first' => $value,
        'last'  => $last,
    ];
}

if ($entries === []) {
    redirect('ban/admin/' . $type, __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Insert (all entries already validated)
// ------------------------------------------------------------------
$currentUserId = (int) Auth::id();

foreach ($entries as $entry) {
    DB::run(
        'INSERT INTO bans (added, addedby, first, last, comment, type)
         VALUES (?, ?, ?, ?, ?, ?)',
        [
            date('Y-m-d H:i:s'),
            $currentUserId,
            $entry['first'],
            $entry['last'],
            $comment,
            $type,
        ]
    );

    LogsHelper::write(sprintf(
        __('Ban Added'),
        $entry['first'],
        (string) $currentUserId
    ));
}

redirect(
    'ban/admin/' . $type,
    __('Success'),
    'success'
);