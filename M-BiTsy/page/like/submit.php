<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Like / unlike / thanks / unthanks for various content types.
 *
 * Route: /like/submit/{id}/{type}/{action}
 *
 * Types:   torrent | forum | comment | user
 * Actions: like | unlike | thanks | unthanks
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$currentUser = Auth::user();
$uid         = (int) ($currentUser->id ?? 0);

$id     = (int) router_param(0, 0);
$type   = strtolower((string) router_param(1, ''));
$action = strtolower((string) router_param(2, ''));

if ($id < 1 || $uid < 1) {
    redirect('home', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Allowed content types and their return paths
// ------------------------------------------------------------------
$allowed = [
    'torrent' => 'torrent/view/',
    'forum'   => 'post/view/',
    'comment' => 'comment/view/',
    'user'    => 'profile/view/',
];

if (!isset($allowed[$type])) {
    redirect('home', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Allowed actions mapped to reaction + add/remove
// ------------------------------------------------------------------
$actions = [
    'like'     => ['reaction' => 'like',   'add' => true],
    'unlike'   => ['reaction' => 'like',   'add' => false],
    'thanks'   => ['reaction' => 'thanks', 'add' => true],
    'unthanks' => ['reaction' => 'thanks', 'add' => false],
];

if (!isset($actions[$action])) {
    redirect('home', __('Nothing Found'), 'info');
}

$reaction = $actions[$action]['reaction'];
$add      = $actions[$action]['add'];

// ------------------------------------------------------------------
// Add or remove the reaction
// ------------------------------------------------------------------
if ($add) {
    // Insert, ignoring duplicates
    DB::run(
        'INSERT IGNORE INTO likes (user, liked, added, type, reaction)
         VALUES (?, ?, ?, ?, ?)',
        [$uid, $id, date('Y-m-d H:i:s'), $type, $reaction]
    );
} else {
    DB::run(
        'DELETE FROM likes
         WHERE user = ?
           AND liked = ?
           AND type = ?
           AND reaction = ?',
        [$uid, $id, $type, $reaction]
    );
}

// ------------------------------------------------------------------
// Redirect back with flash message
// ------------------------------------------------------------------
$back = $allowed[$type] . $id;

$message = match ($action) {
    'like'     => __('Item Liked'),
    'unlike'   => __('Item Unliked'),
    'thanks'   => __('Give Appreciate'),
    'unthanks' => __('Appreciation Removed'),
    default    => __('Success'),
};

redirect($back, $message, 'success');