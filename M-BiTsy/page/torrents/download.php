<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Stream a .torrent file without loading the site theme.
 *
 * Route: /torrents/download/{id}/{passkey?}
 *
 * - Guests on open trackers get no invented passkey
 * - Announce URL only includes passkey when one is known
 * - VIP / thanks / ban checks as configured
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Torrents\TorrentFile;

$id  = (int) router_param(0, 0);
$key = (string) router_param(1, '');

if ($id < 1) {
    redirect('torrents/browse', __('Missing ID'), 'info');
}

/** Read a field from array or object user data. */
$getUserValue = static function ($user, string $field, $default = null) {
    if (is_array($user)) {
        return $user[$field] ?? $default;
    }
    if (is_object($user)) {
        return $user->$field ?? $default;
    }
    return $default;
};

// ------------------------------------------------------------------
// Resolve user by session or passkey
// ------------------------------------------------------------------
$user    = null;
$passkey = '';

if (Auth::check()) {
    // Logged-in user – use session data
    $user    = Auth::user();
    $passkey = (string) $getUserValue($user, 'passkey', '');
} elseif ($key !== '') {
    // Guest download via passkey in URL
    $user = DB::run(
        'SELECT u.id, u.class, u.downloadbanned, u.enabled, u.status, u.passkey,
                g.maxslots, p.can_download, p.view_torrents
         FROM users u
         LEFT JOIN groups g ON g.group_id = u.class
         LEFT JOIN permissions p ON p.permission_id = g.permission_id
         WHERE u.passkey = ?
         LIMIT 1',
        [$key]
    )->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $passkey = $key;
    }
}

// ------------------------------------------------------------------
// Members-only and permission checks
// ------------------------------------------------------------------
if (!empty(CONFIG['MEMBERSONLY'])) {
    if (!$user) {
        redirect('authorise/login', __('Members Only'), 'info');
    }

    if ($getUserValue($user, 'can_download', '') === 'no') {
        redirect('home', __('No Permission To Download'), 'info');
    }

    if ($getUserValue($user, 'downloadbanned', '') === 'yes') {
        redirect('home', __('Download Ban'), 'info');
    }

    if ($getUserValue($user, 'view_torrents', '') !== 'yes') {
        redirect('home', __('No Torrent View'), 'info');
    }
}

// ------------------------------------------------------------------
// Load torrent
// ------------------------------------------------------------------
$torrent = DB::run(
    'SELECT id, filename, banned, external, announce, owner, vip
     FROM torrents WHERE id = ? LIMIT 1',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

if (!$torrent) {
    redirect('home', __('Torrent Not Found'), 'info');
}

if (($torrent['banned'] ?? '') === 'yes') {
    redirect('home', __('Banned Torrent'), 'info');
}

// ------------------------------------------------------------------
// VIP check
// ------------------------------------------------------------------
$viewLevels = ['VIP', 'Moderator', 'Super Moderator', 'Administrator'];
$allow = in_array($user->level ?? '', $viewLevels, true);
  
if (($torrent['vip'] ?? '') === 'yes' && !$allow) {
    redirect('home', __('VIP To Download'), 'info');
}

// ------------------------------------------------------------------
// Force thanks check (must have “liked/thanked” the torrent first)
// ------------------------------------------------------------------
if (!empty(CONFIG['FORCETHANKS']) && !empty(CONFIG['MEMBERSONLY']) && $user) {
    $userId  = (int) $getUserValue($user, 'id', 0);
    $ownerId = (int) ($torrent['owner'] ?? 0);

    // Owner is exempt
    if ($userId > 0 && $userId !== $ownerId) {
        $liked = DB::run(
            'SELECT 1 FROM likes WHERE liked = ? AND type = ? AND user = ? LIMIT 1',
            [$id, 'torrent', $userId]
        )->fetchColumn();

        if (!$liked) {
            redirect('torrent/view/' . $id, __('Please Thank'), 'info');
        }
    }
}

// ------------------------------------------------------------------
// Check physical .torrent file exists
// ------------------------------------------------------------------
$filePath = TORRENT_PATH . '/' . $id . '.torrent';

if (!is_file($filePath) || !is_readable($filePath)) {
    redirect('home', __('File Not Found'), 'info');
}

// ------------------------------------------------------------------
// Hit counter (once per session)
// ------------------------------------------------------------------
$sessionKey = 'd_' . $id;

if (empty($_SESSION[$sessionKey])) {
    DB::run('UPDATE torrents SET hits = hits + 1 WHERE id = ?', [$id]);
    $_SESSION[$sessionKey] = 1;
}

// ------------------------------------------------------------------
// Prepare download filename
// ------------------------------------------------------------------
$originalName = basename(str_replace('\\', '/', (string) ($torrent['filename'] ?? 'download')));
$siteName     = str_replace(['http://', 'https://', '/'], '', URLROOT);
$downloadName = pathinfo($originalName, PATHINFO_FILENAME) . '[' . $siteName . '].torrent';
$downloadName = preg_replace('/[\x00-\x1F\x7F"\\\\\/]/', '', $downloadName) ?: 'download.torrent';

// ------------------------------------------------------------------
// Clear output buffers and send download headers
// ------------------------------------------------------------------
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/x-bittorrent');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');

// ------------------------------------------------------------------
// Internal tracker – rewrite announce URL (and strip announce-list)
// ------------------------------------------------------------------
if (($torrent['external'] ?? 'no') !== 'yes') {
    try {
        $torrentFile = TorrentFile::load($filePath);
        $announceUrl = rtrim(URLROOT, '/') . '/announce.php';

        // Only append passkey when we actually have one
        if ($passkey !== '') {
            $announceUrl .= '?passkey=' . rawurlencode($passkey);
        }

        $torrentFile->setAnnounce($announceUrl);
        $torrentFile->unsetRootField('announce-list');
        $downloadData = $torrentFile->dumpToString();
    } catch (Throwable $e) {
        error_log('Torrent download error: ' . $e->getMessage());
        http_response_code(500);
        exit;
    }

    header('Content-Length: ' . strlen($downloadData));
    echo $downloadData;
    exit;
}

// ------------------------------------------------------------------
// External torrent – serve original file unchanged
// ------------------------------------------------------------------
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
exit;