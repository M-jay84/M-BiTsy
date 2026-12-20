<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Updates an existing ban entry.
 *
 * Validates the new values according to the selected ban type
 * before writing to the database.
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
$id      = (int) input_string('id');
$type    = input_string('type');
$first   = trim(input_string('first'));
$last    = trim(input_string('last'));
$comment = trim(input_string('comment'));

$allowedTypes = ['ip', 'username', 'email', 'domain'];

if (
    $id < 1 ||
    !in_array($type, $allowedTypes, true) ||
    $first === '' ||
    $comment === '' ||
    strlen($comment) > 200
) {
    redirect('ban/admin', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Ensure the ban exists
// ------------------------------------------------------------------
$existing = DB::run(
    'SELECT id, first, last, type FROM bans WHERE id = ? LIMIT 1',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

if (!$existing) {
    redirect('ban/admin', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Type-specific validation
// ------------------------------------------------------------------
if ($type === 'ip') {
    if ($last !== '') {
        // Validate start/end range
        $startBinary = @inet_pton($first);
        $endBinary   = @inet_pton($last);

        if (
            $startBinary === false ||
            $endBinary === false ||
            strlen($startBinary) !== strlen($endBinary) ||
            strcmp($startBinary, $endBinary) > 0
        ) {
            redirect('ban/admin/ip', __('Invalid Request'), 'info');
        }
    } elseif (str_contains($first, '/')) {
        // Validate CIDR notation
        $parts  = explode('/', $first, 2);
        $binary = @inet_pton($parts[0]);

        if (
            $binary === false ||
            !ctype_digit($parts[1]) ||
            (int) $parts[1] > strlen($binary) * 8
        ) {
            redirect('ban/admin/ip', __('Invalid Request'), 'info');
        }
    } elseif (filter_var($first, FILTER_VALIDATE_IP) === false) {
        redirect('ban/admin/ip', __('Invalid Request'), 'info');
    }
} elseif ($type === 'username') {
    if (
        $last !== '' ||
        strlen($first) > 255 ||
        preg_match('/[\x00-\x1F\x7F]/', $first)
    ) {
        redirect('ban/admin/username', __('Invalid Request'), 'info');
    }
} elseif ($type === 'email') {
    $first = strtolower($first);

    if (
        $last !== '' ||
        strlen($first) > 255 ||
        filter_var($first, FILTER_VALIDATE_EMAIL) === false
    ) {
        redirect('ban/admin/email', __('Invalid Request'), 'info');
    }
} elseif ($type === 'domain') {
    $first = strtolower(rtrim(ltrim($first, '@'), '.'));

    if (
        $last !== '' ||
        strlen($first) > 255 ||
        filter_var($first, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
    ) {
        redirect('ban/admin/domain', __('Invalid Request'), 'info');
    }
}

// ------------------------------------------------------------------
// Update
// ------------------------------------------------------------------
DB::run(
    'UPDATE bans
     SET first = ?, last = ?, comment = ?, type = ?
     WHERE id = ?',
    [
        $first,
        $last !== '' ? $last : null,
        $comment,
        $type,
        $id,
    ]
);

LogsHelper::write(sprintf(
    'Ban (%s) was edited by %s',
    $first,
    (string) Auth::id()
));

redirect(
    'ban/admin/' . $type,
    __('Action Complete'),
    'success'
);