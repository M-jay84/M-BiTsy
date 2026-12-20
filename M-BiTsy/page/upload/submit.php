<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Process a torrent upload.
 *
 * Validates the .torrent / NFO / images, parses metadata via TorrentFile,
 * stores the record, optional media metadata, tags, and logs the upload.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;
use Backend\Libs\Helpers\TagsHelper;
use Backend\Libs\Helpers\TmdbHelper;
use Backend\Libs\Torrents\Scraper;
use Backend\Libs\Torrents\TorrentFile;

// ------------------------------------------------------------------
// Permissions
// ------------------------------------------------------------------
$currentUser = Auth::user();

if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (($currentUser->can_upload ?? '') !== 'yes') {
    redirect('home', __('No Permission'), 'info');
}

if (!empty(CONFIG['UPLOADERSONLY']) && !Auth::isStaff()) {
    redirect('home', __('Upload Only For Uploaders'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('upload/torrent', __('Action Failed'), 'info');
}

// ------------------------------------------------------------------
// Torrent file checks
// ------------------------------------------------------------------
if (
    empty($_FILES['torrent']['tmp_name'])
    || ($_FILES['torrent']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
) {
    redirect('upload/torrent', __('Upload Error'), 'info');
}

if (!is_uploaded_file($_FILES['torrent']['tmp_name'])) {
    redirect('upload/torrent', __('Upload Error'), 'info');
}

$fname = (string) ($_FILES['torrent']['name'] ?? '');

if ($fname === '') {
    redirect('upload/torrent', __('Empty Filename'), 'info');
}

// Reject dangerous / path-like characters in the original filename
if (preg_match('/[\x00-\x1F\x7F\/\\\\:*?"<>|]/', $fname)) {
    redirect('upload/torrent', __('Upload Invalid Filename'), 'info');
}

if (!preg_match('/\.torrent$/i', $fname)) {
    redirect('upload/torrent', __('Not Torrent'), 'info');
}

// ------------------------------------------------------------------
// NFO checks (optional)
// ------------------------------------------------------------------
$nfo    = 'no';
$nfoTmp = '';

if (!empty($_FILES['nfo']['name'])) {
    if (($_FILES['nfo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        redirect('upload/torrent', __('Upload Error'), 'info');
    }

    $nfoName = (string) $_FILES['nfo']['name'];

    if (!preg_match('/\.nfo$/i', $nfoName)) {
        redirect('upload/torrent', __('Upload Not NFO'), 'info');
    }

    if ((int) $_FILES['nfo']['size'] > 65535) {
        redirect('upload/torrent', __('NFO Upload Size'), 'info');
    }

    if (!is_uploaded_file($_FILES['nfo']['tmp_name'])) {
        redirect('upload/torrent', __('Upload Error'), 'info');
    }

    $nfoTmp = (string) $_FILES['nfo']['tmp_name'];
}

// ------------------------------------------------------------------
// Form fields
// ------------------------------------------------------------------
$descr  = trim(input_string('descr')) ?: __('Upload No Desc');
$vip    = input_int('vip', 0) === 1 ? 'yes' : 'no';
$free   = input_int('free', 0) === 1 ? '1' : '0';
$tube   = trim(input_string('tube'));
$tmdb   = trim(input_string('tmdb'));
$anon   = isset($_POST['anonycheck']) ? 'yes' : 'no';
$langId = max(1, input_int('language', 1));
$catId  = input_int('type', 0);
$name   = trim(input_string('name'));

if ($catId < 1) {
    redirect('upload/torrent', __('Upload No Cat'), 'info');
}

// ------------------------------------------------------------------
// Prepare temporary torrent file
// ------------------------------------------------------------------
$torrentDir = TORRENT_PATH;

if (!is_dir($torrentDir) || !is_writable($torrentDir)) {
    redirect('upload/torrent', __('Upload Could Not Be Copied'), 'info');
}

$tmpPath = $torrentDir . '/pending-' . bin2hex(random_bytes(12)) . '.torrent';

if (!move_uploaded_file($_FILES['torrent']['tmp_name'], $tmpPath)) {
    redirect('upload/torrent', __('Upload Could Not Be Copied'), 'info');
}

// ------------------------------------------------------------------
// Parse torrent metadata
// ------------------------------------------------------------------
try {
    $torrent     = TorrentFile::load($tmpPath);
    $torrentName = $torrent->getName();
    $protocol    = $torrent->getProtocol();
    $fileMode    = $torrent->getFileMode();
    $parsed      = $torrent->parse();

    $totalSize = (int) ($parsed['total_size'] ?? 0);
    $fileCount = (int) ($parsed['count'] ?? 0);
    $filelist  = serialize($parsed['fileTree'] ?? []);

    $hashes = $torrent->getInfoHashs();
    $hashV1 = strtolower((string) ($hashes['v1'] ?? ''));
    $hashV2 = strtolower((string) ($hashes['v2'] ?? ''));

    $infoHash  = '';
    $infoHash2 = '';

    // Prefer v1 hash when available; fall back to truncated v2 for pure v2 torrents
    if ($protocol === TorrentFile::PROTOCOL_V2) {
        $infoHash = substr($hashV2, 0, 40);
    } elseif ($protocol === TorrentFile::PROTOCOL_HYBRID) {
        $infoHash  = $hashV1;
        $infoHash2 = substr($hashV2, 0, 40);
    } elseif ($protocol === TorrentFile::PROTOCOL_V1) {
        $infoHash = $hashV1;
    }

    if ($infoHash === '') {
        redirect('upload/torrent', __('Torrent info hash is missing.'), 'info');
    }

    $announce     = trim((string) $torrent->getAnnounce());
    $announceList = $torrent->getAnnounceList() ?? [];

} catch (Throwable $e) {
    @unlink($tmpPath);
    redirect('upload/torrent', __('Error Torrent'), 'info');
}

// ------------------------------------------------------------------
// Tracker announce (internal vs external)
// ------------------------------------------------------------------

// Get configured tracker URLs (comma separated).
$siteAnnounces = array_filter(
    array_map('trim', explode(',', (string) CONFIG['ANNOUNCELIST']))
);

// Check whether this torrent uses one of our own trackers.
$external = in_array($announce, $siteAnnounces, true) ? 'no' : 'yes';

// Reject external trackers if the site does not allow them.
if ($external === 'yes' && empty(CONFIG['ALLOWEXTERNAL'])) {
    @unlink($tmpPath);
    redirect('upload/torrent', __('Upload No Tracker Announce'), 'info');
}

// Ensure there is always an announce-list.
if ($announceList === [] && $announce !== '') {
    $announceList = [[$announce]];
}

// Store tracker list (serialized).
$announcelist = serialize(
    $external === 'yes' ? $announceList : [[$announce]]
);

// ------------------------------------------------------------------
// Display name (fall back to torrent name or original filename)
// ------------------------------------------------------------------
if ($name === '') {
    $name = $torrentName ?: $fname;
}

$name = preg_replace('/\.torrent$/i', '', $name);
$name = str_replace('_', ' ', (string) $name);
$name = trim($name);

if ($name === '') {
    @unlink($tmpPath);
    redirect('upload/torrent', __('Empty Filename'), 'info');
}

// ------------------------------------------------------------------
// Image validation (size + mime type)
// ------------------------------------------------------------------
$allowedTypes = CONFIG['ALLOWEDIMAGETYPES'] ?? [];
$maxSize      = (int) (CONFIG['IMAGEMAXFILESIZE'] ?? 0);

$imageFields = [0 => 'image0', 1 => 'image1'];
$images      = ['', ''];

foreach ($imageFields as $index => $field) {
    if (empty($_FILES[$field]['name'])) {
        continue;
    }

    if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        @unlink($tmpPath);
        redirect('upload/torrent', __('Upload Error'), 'info');
    }

    if (!is_uploaded_file($_FILES[$field]['tmp_name'])) {
        @unlink($tmpPath);
        redirect('upload/torrent', __('Upload Error'), 'info');
    }

    if ($maxSize < 1 || (int) $_FILES[$field]['size'] > $maxSize) {
        @unlink($tmpPath);
        redirect('upload/torrent', __('Invalid File Size Image'), 'info');
    }

    $imageInfo = @getimagesize($_FILES[$field]['tmp_name']);

    if (
        !$imageInfo
        || empty($imageInfo['mime'])
        || !isset($allowedTypes[$imageInfo['mime']])
    ) {
        @unlink($tmpPath);
        redirect('upload/torrent', __('Invalid Filetype Image'), 'info');
    }
}

// ------------------------------------------------------------------
// Insert torrent record
// ------------------------------------------------------------------
try {
    DB::run(
        'INSERT INTO torrents
            (filename, owner, name, vip, descr, image1, image2, category, tube,
             added, info_hash, size, numfiles, type, save_as, announce, external,
             nfo, torrentlang, anon, last_action, freeleech, tmdb, announcelist,
             filelist, info_hash2, protocol)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [
            $fname,
            (int) $currentUser->id,
            $name,
            $vip,
            $descr,
            '',
            '',
            $catId,
            $tube,
            date('Y-m-d H:i:s'),
            $infoHash,
            $totalSize,
            $fileCount,
            $fileMode,
            $fname,
            $announce,
            $external,
            'no',
            $langId,
            $anon,
            date('Y-m-d H:i:s'),
            $free,
            $tmdb,
            $announcelist,
            $filelist,
            $infoHash2,
            $protocol
        ]
    );
} catch (PDOException $e) {
    @unlink($tmpPath);
    redirect('upload/torrent', __('Action Failed'), 'info');
}

$id = (int) DB::lastInsertId();

if ($id < 1) {
    @unlink($tmpPath);
    redirect('upload/torrent', __('Action Failed'), 'info');
}

// Move temporary .torrent to its final location (id.torrent)
$finalTorrentPath = $torrentDir . '/' . $id . '.torrent';

if (!@rename($tmpPath, $finalTorrentPath)) {
    DB::run('DELETE FROM torrents WHERE id = ?', [$id]);
    @unlink($tmpPath);
    redirect('upload/torrent', __('Action Failed'), 'info');
}

// ------------------------------------------------------------------
// NFO file
// ------------------------------------------------------------------
if ($nfoTmp !== '') {
    if (move_uploaded_file($nfoTmp, NFOS_PATH . '/' . $id . '.nfo')) {
        $nfo = 'yes';
    }
}

// ------------------------------------------------------------------
// Save images (resize + store)
// ------------------------------------------------------------------
foreach ($imageFields as $index => $field) {
    if (empty($_FILES[$field]['name'])) {
        continue;
    }

    $savedFile = save_image(
        $_FILES[$field]['tmp_name'],
        IMAGE_PATH,
        $id . $index,
        1600,
        1600
    );

    if ($savedFile === false) {
        // Roll back everything on image failure
        DB::run('DELETE FROM torrents WHERE id = ?', [$id]);
        @unlink($finalTorrentPath);

        if ($nfo === 'yes') {
            @unlink(NFOS_PATH . '/' . $id . '.nfo');
        }

        redirect('upload/torrent', __('Error Image Upload'), 'info');
    }

    $images[$index] = $savedFile;
}

// Update the torrent row with the real image filenames and NFO flag
DB::run(
    'UPDATE torrents SET image1 = ?, image2 = ?, nfo = ? WHERE id = ?',
    [$images[0], $images[1], $nfo, $id]
);

// ------------------------------------------------------------------
// Tags & media metadata
// ------------------------------------------------------------------
$tags = $_POST['tags'] ?? [];
TagsHelper::save_torrent_tags($id, is_array($tags) ? $tags : []);

if (!empty(CONFIG['_TMDBswitch'])) {
    TmdbHelper::submit($id, $tmdb);
}

// ------------------------------------------------------------------
// Log and shoutbox announcement
// ------------------------------------------------------------------
LogsHelper::write(
    sprintf(__('Torrent Uploaded'), $name, $currentUser->username)
);

$shout = 'New Torrent: [url=' . URLROOT . '/torrent/view/' . $id . ']'
       . $name . '[/url] has been uploaded'
       . ($anon === 'no' ? ' by ' . $currentUser->username : '');

DB::run(
    'INSERT INTO shoutbox (userid, date, user, message) VALUES (?,?,?,?)',
    [0, date('Y-m-d H:i:s'), 'System', $shout]
);

// ------------------------------------------------------------------
// External scrape (if needed) and redirect
// ------------------------------------------------------------------
if ($external === 'yes') {
    Scraper::ScrapeId($id, $announcelist, '', 4, 2);
    $msg = sprintf(__('Torrent Upload External'), $name, $id);
} else {
    $msg = sprintf(__('Torrent Upload Local'), $name, $id, $id);
}

redirect('torrent/view/' . $id, $msg, 'success');