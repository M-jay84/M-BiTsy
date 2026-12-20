<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Delete a torrent (owner or staff with delete_torrents).
 *
 * Expects POST: id, delreason, torrentname.
 * Cleans related tables, physical files, logs, and notifies owner if needed.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;
use Backend\Libs\Helpers\MessagesHelper;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Access & request checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('torrents/browse', __('Invalid Request'), 'info');
}

$torrentId   = input_int('id', 0);
$delreason   = trim(input_string('delreason'));
$torrentname = input_string('torrentname');

if ($torrentId < 1) {
    redirect('home', __('Missing ID'), 'info');
}

if ($delreason === '') {
    redirect('torrent/view/' . $torrentId, __('Missing Form Data'), 'info');
}

// ------------------------------------------------------------------
// Load torrent and check ownership / permission
// ------------------------------------------------------------------
$torrent = DB::run(
    'SELECT id, name, owner, image1, image2 FROM torrents WHERE id = ?',
    [$torrentId]
)->fetch(PDO::FETCH_ASSOC);

if (!$torrent) {
    redirect('home', __('Torrent Not Found'), 'info');
}

$isOwner   = (int) $currentUser->id === (int) $torrent['owner'];
$canDelete = ($currentUser->delete_torrents ?? '') === 'yes';

if (!$isOwner && !$canDelete) {
    redirect('torrent/view/' . $torrentId, __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Related database rows
// ------------------------------------------------------------------
foreach (['peers', 'comments', 'ratings', 'files'] as $table) {
    DB::run("DELETE FROM `$table` WHERE torrent = ?", [$torrentId]);
}

DB::run('DELETE FROM snatched WHERE tid = ?', [$torrentId]);
DB::run('DELETE FROM torrenttag WHERE torrent_id = ?', [$torrentId]);
DB::run('DELETE FROM reports WHERE votedfor = ? AND type = ?', [$torrentId, 'torrent']);
DB::run('DELETE FROM likes WHERE liked = ? AND type = ?', [$torrentId, 'torrent']);

// ------------------------------------------------------------------
// Physical files (.torrent, NFO, images)
// ------------------------------------------------------------------
$torrentFile = TORRENT_PATH . '/' . $torrentId . '.torrent';

if (is_file($torrentFile)) {
    @unlink($torrentFile);
}

$nfoFile = NFOS_PATH . '/' . $torrentId . '.nfo';

if (is_file($nfoFile)) {
    @unlink($nfoFile);
}

if (!empty($torrent['image1'])) {
    @unlink(IMAGE_PATH . '/' . $torrent['image1']);
}

if (!empty($torrent['image2'])) {
    @unlink(IMAGE_PATH . '/' . $torrent['image2']);
}

// ------------------------------------------------------------------
// Torrent row itself
// ------------------------------------------------------------------
DB::run('DELETE FROM torrents WHERE id = ?', [$torrentId]);

// ------------------------------------------------------------------
// Log + notify owner (if deleted by staff)
// ------------------------------------------------------------------
$staffName = $currentUser->username ?? 'Staff';

LogsHelper::write(
    "{$staffName} deleted torrent ID:{$torrentId} - {$torrentname} - Reason: {$delreason}"
);

if (!$isOwner && (int) $torrent['owner'] > 0) {
    MessagesHelper::newinsert([
        'sender'   => 0,
        'receiver' => (int) $torrent['owner'],
        'added'    => date('Y-m-d H:i:s'),
        'subject'  => __('Torrent Deleted'),
        'msg'      => ($torrentname ?: $torrent['name']) . ' — ' . $delreason,
        'unread'   => 'yes',
        'location' => 'in',
    ]);
}

redirect('torrents/browse', __('Delete Complete'), 'success');