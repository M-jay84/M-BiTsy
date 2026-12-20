<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Request a reseed for a dead internal torrent.
 *
 * Notifies the last 20 completers and the owner via PM.
 * Cookie-limited to once per torrent per 30 days.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\MessagesHelper;

$currentUser = Auth::user();
$id          = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (($currentUser->view_torrents ?? '') !== 'yes' && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('home', __('No Torrent View'), 'info');
}

if ($id < 1) {
    redirect('torrents/browse', __('Missing ID'), 'info');
}

// Cookie limit: one reseed request per torrent every 30 days
if (isset($_COOKIE['reseed' . $id])) {
    redirect('torrent/view/' . $id, __('Reseed Already Asked'), 'info');
}

// ------------------------------------------------------------------
// Load torrent
// ------------------------------------------------------------------
$torrent = DB::run(
    'SELECT id, name, owner, banned, external FROM torrents WHERE id = ?',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

if (!$torrent || ($torrent['banned'] ?? '') === 'yes') {
    redirect('home', __('Torrent Not Found'), 'info');
}

// Only internal torrents support reseeds
if (($torrent['external'] ?? '') === 'yes') {
    redirect('torrent/view/' . $id, __('External'), 'info');
}

// ------------------------------------------------------------------
// Build PM message
// ------------------------------------------------------------------
$message = sprintf(
    __('Reseed Message'),
    $currentUser->username ?? 'User',
    URLROOT,
    $id
);

// ------------------------------------------------------------------
// Find recent completers (up to 20)
// ------------------------------------------------------------------
$completers = DB::run(
    "SELECT DISTINCT u.id
     FROM snatched s
     INNER JOIN users u ON u.id = s.uid
     WHERE s.tid = ?
       AND s.completed = '1'
       AND u.enabled = 'yes'
       AND u.status = 'confirmed'
       AND u.id != ?
     ORDER BY s.last_time DESC, s.sid DESC
     LIMIT 20",
    [$id, (int) $currentUser->id]
)->fetchAll(PDO::FETCH_COLUMN) ?: [];

$sent      = 0;
$receivers = [];

foreach ($completers as $uid) {
    $uid = (int) $uid;

    if ($uid < 1 || isset($receivers[$uid])) {
        continue;
    }

    $receivers[$uid] = true;

    MessagesHelper::newinsert([
        'subject'  => __('New Reseed'),
        'sender'   => (int) $currentUser->id,
        'receiver' => $uid,
        'added'    => date('Y-m-d H:i:s'),
        'msg'      => $message,
        'unread'   => 'yes',
        'location' => 'in',
    ]);

    $sent++;
}

// ------------------------------------------------------------------
// Also notify the owner (if different)
// ------------------------------------------------------------------
$ownerId = (int) ($torrent['owner'] ?? 0);

if ($ownerId > 0 && $ownerId !== (int) $currentUser->id && !isset($receivers[$ownerId])) {
    MessagesHelper::newinsert([
        'subject'  => __('New Reseed'),
        'sender'   => (int) $currentUser->id,
        'receiver' => $ownerId,
        'added'    => date('Y-m-d H:i:s'),
        'msg'      => $message,
        'unread'   => 'yes',
        'location' => 'in',
    ]);
    $sent++;
}

// ------------------------------------------------------------------
// Set cookie so the same user cannot spam requests
// ------------------------------------------------------------------
setcookie('reseed' . $id, (string) $id, [
    'expires'  => time() + (86400 * 30),
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
]);

if ($sent < 1) {
    redirect('torrent/view/' . $id, __('No eligible users found to ask for a reseed'), 'info');
}

redirect('torrent/view/' . $id, __('Reseed Sent'), 'success');