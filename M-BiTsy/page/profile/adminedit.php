<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff admin edit of a user account.
 *
 * Route: /profile/adminedit/{id} (POST)
 *
 * Updates account details, transfer statistics, permissions,
 * bans, VIP status, passkey and password.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\GroupsHelper;
use Backend\Libs\Helpers\LogsHelper;
use Backend\Libs\Helpers\MessagesHelper;

$currentUser = Auth::user();
$id          = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check() || !Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if ($id < 1) {
    redirect('home', __('Missing ID'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('profile/view/' . $id, __('Invalid Request'), 'info');
}

// Low-class staff may only edit themselves
if (
    (int) ($currentUser->class ?? 0) < 5
    && $id !== (int) $currentUser->id
) {
    redirect('profile/view/' . $id, __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Load existing account details
// ------------------------------------------------------------------
$target = DB::run(
    'SELECT class FROM users WHERE id = ? LIMIT 1',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

if (!$target) {
    redirect('home', __('User Not Found'), 'info');
}

$oldClass   = (int) $target['class'];
$actorClass = (int) ($currentUser->class ?? 0);
$newClass   = input_int('class', $oldClass);

// Validate class permissions (cannot promote/demote at or above own class)
if ($newClass !== $oldClass && $id !== (int) $currentUser->id) {
    if ($oldClass >= $actorClass || $newClass >= $actorClass) {
        redirect('profile/view/' . $id, __('No Permission'), 'info');
    }
}

// ------------------------------------------------------------------
// Build update data
// ------------------------------------------------------------------
$yesNo = static function (string $field): string {
    return input_string($field) === 'yes' ? 'yes' : 'no';
};

$data = [
    'downloaded'     => strtobytes(input_string('downloaded')),
    'uploaded'       => strtobytes(input_string('uploaded')),
    'ip'             => input_string('ip'),
    'class'          => $newClass,
    'donated'        => input_string('donated'),
    'warned'         => $yesNo('warned'),
    'downloadbanned' => $yesNo('downloadbanned'),
    'shoutboxpos'    => $yesNo('shoutboxpos'),
    'forumbanned'    => $yesNo('forumbanned'),
    'modcomment'     => input_string('modcomment'),
    'enabled'        => $yesNo('enabled'),
    'invites'        => max(0, input_int('invites', 0)),
    'email'          => input_string('email'),
    'seedbonus'      => input_string('bonus'),
    'vip'            => $yesNo('vip'),
    'vipuntil'       => input_string('vipuntil'),
    'ratiowarned'    => $yesNo('ratiowarned'),
];

// Generate a secure new passkey when requested
if (input_string('resetpasskey') === 'yes') {
    $data['passkey'] = bin2hex(random_bytes(16));
}

// Change password only when explicitly requested and supplied
if (input_string('chgpasswd') === 'yes') {
    $plain = input_string('password');

    if ($plain !== '') {
        $data['password'] = password_hash($plain, PASSWORD_DEFAULT);

        LogsHelper::write(
            ($currentUser->username ?? '') . " changed password for user {$id}"
        );
    }
}

// ------------------------------------------------------------------
// Single UPDATE instead of one query per column
// ------------------------------------------------------------------
$sets   = [];
$params = [];

foreach ($data as $col => $val) {
    if (!preg_match('/^[a-z0-9_]+$/i', $col)) {
        continue;
    }

    $sets[]   = "`$col` = ?";
    $params[] = $val;
}

if ($sets !== []) {
    $params[] = $id;

    DB::run(
        'UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?',
        $params
    );
}

// ------------------------------------------------------------------
// Send PM when the user's class changes
// ------------------------------------------------------------------
if ($oldClass !== $newClass) {
    $pro = $newClass > $oldClass ? 'promoted' : 'demoted';

    $msg = 'You have been ' . $pro . ' to '
         . GroupsHelper::GetUserClassName($newClass)
         . ' by ' . ($currentUser->username ?? '');

    MessagesHelper::newinsert([
        'sender'   => 0,
        'receiver' => $id,
        'added'    => date('Y-m-d H:i:s'),
        'subject'  => __('Group Change'),
        'msg'      => $msg,
        'unread'   => 'yes',
        'location' => 'in',
    ]);
}

LogsHelper::write(
    ($currentUser->username ?? '') . " edited user {$id}"
);

redirect('profile/view/' . $id, __('Update Complete'), 'success');