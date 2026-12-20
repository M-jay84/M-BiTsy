<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Save torrent edits (owner or staff with edit_torrents).
 *
 * Route: /torrent/submit/{id}
 *
 * Owners can edit their own torrent details.
 * Staff can additionally edit moderation and promotion settings.
 * Technical torrent-file fields are not editable here.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\LogsHelper;
use Backend\Libs\Helpers\TagsHelper;
use Backend\Libs\Helpers\TmdbHelper;

$currentUser = Auth::user();
$id          = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Access & request checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if ($id < 1 || !is_post() || !csrf_verify()) {
    redirect('torrent/view/' . max($id, 0), __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Load existing torrent
// ------------------------------------------------------------------
$row = DB::run(
    'SELECT owner, image1, image2, name, external FROM torrents WHERE id = ?',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    redirect('home', __('Torrent Not Found'), 'info');
}

$isOwner = (int) $currentUser->id === (int) $row['owner'];
$canEdit = ($currentUser->edit_torrents ?? '') === 'yes';

if (!$isOwner && !$canEdit) {
    redirect('home', __('No Permission'), 'info');
}

$isInternal = ($row['external'] ?? '') !== 'yes';

$updateset = [];

// ------------------------------------------------------------------
// Basic fields (name, description, category, language)
// ------------------------------------------------------------------
$name = trim(input_string('name'));

if ($name !== '') {
    $updateset['name'] = $name;
}

$updateset['descr'] = input_string('descr');

// Category: form field is named category, not type.
$category = input_int('category', 0);

if ($category > 0) {
    $updateset['category'] = $category;
}

// Language
$language = input_int('language', 0);

if ($language > 0) {
    $updateset['torrentlang'] = $language;
}

// ------------------------------------------------------------------
// Optional feature fields
// Only update when the feature is enabled and its field is present.
// ------------------------------------------------------------------

// TMDB
if (!empty(CONFIG['_TMDBswitch']) && isset($_POST['tmdb'])) {
    $updateset['tmdb'] = input_string('tmdb');
}

// YouTube
if (!empty(CONFIG['YOU_TUBE']) && isset($_POST['tube'])) {
    $updateset['tube'] = input_string('tube');
}

// Anonymous upload
if (!empty(CONFIG['ANONYMOUSUPLOAD']) && isset($_POST['anon'])) {
    $updateset['anon'] = !empty($_POST['anon']) ? 'yes' : 'no';
}

// Visible
if (isset($_POST['visible'])) {
    $updateset['visible'] = !empty($_POST['visible']) ? 'yes' : 'no';
}

// ------------------------------------------------------------------
// Staff-only fields
// ------------------------------------------------------------------
if ($canEdit) {

    // Moderation flags
    $updateset['banned'] = !empty($_POST['banned']) ? 'yes' : 'no';
    $updateset['sticky'] = !empty($_POST['sticky']) ? 'yes' : 'no';

    // Banned torrents cannot remain visible.
    if ($updateset['banned'] === 'yes') {
        $updateset['visible'] = 'no';
    }

    // Promotion settings are only editable for internal torrents.
    if ($isInternal) {
        $updateset['vip']       = !empty($_POST['vip']) ? 'yes' : 'no';
        $updateset['freeleech'] = !empty($_POST['freeleech']) ? 1 : 0;
    }
}

// ------------------------------------------------------------------
// NFO (keep / delete / update)
// ------------------------------------------------------------------
$nfoAction = input_string('nfoaction');

if ($nfoAction === 'delete') {

    $nfoFile = rtrim(NFOS_PATH, '/\\') . '/' . $id . '.nfo';

    if (is_file($nfoFile)) {
        @unlink($nfoFile);
    }

    $updateset['nfo'] = 'no';

} elseif ($nfoAction === 'update') {

    if (
        !isset($_FILES['nfofile'])
        || (int) ($_FILES['nfofile']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
    ) {
        redirect('torrent/view/' . $id, __('Upload Error'), 'info');
    }

    $nfoTmp  = (string) $_FILES['nfofile']['tmp_name'];
    $nfoName = (string) ($_FILES['nfofile']['name'] ?? '');

    if (!is_uploaded_file($nfoTmp) || !preg_match('/\.nfo$/i', $nfoName)) {
        redirect('torrent/view/' . $id, __('Upload Not NFO'), 'info');
    }

    if ((int) $_FILES['nfofile']['size'] > 65535) {
        redirect('torrent/view/' . $id, __('NFO Upload Size'), 'info');
    }

    $nfoFile = rtrim(NFOS_PATH, '/\\') . '/' . $id . '.nfo';

    if (!move_uploaded_file($nfoTmp, $nfoFile)) {
        redirect('torrent/view/' . $id, __('Action Failed'), 'info');
    }

    $updateset['nfo'] = 'yes';
}

// ------------------------------------------------------------------
// Images (keep / delete / update)
// ------------------------------------------------------------------
$imageFields = [
    1 => ['upload' => 'image0', 'action' => 'img1action'],
    2 => ['upload' => 'image1', 'action' => 'img2action'],
];

foreach ($imageFields as $number => $settings) {

    $dbField     = 'image' . $number;
    $uploadField = $settings['upload'];
    $action      = input_string($settings['action']);
    $oldName     = (string) ($row[$dbField] ?? '');

    if ($action === 'delete') {

        if ($oldName !== '') {
            $oldFile = rtrim(IMAGE_PATH, '/\\') . '/'
                     . basename(str_replace('\\', '/', $oldName));

            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        $updateset[$dbField] = '';

    } elseif (
        $action === 'update'
        && !empty($_FILES[$uploadField]['tmp_name'])
    ) {

        $newFile = save_image(
            $_FILES[$uploadField]['tmp_name'],
            IMAGE_PATH,
            $id . ($number - 1),
            1600,
            1600
        );

        if ($newFile === false) {
            redirect('torrent/view/' . $id, __('Error Image Upload'), 'info');
        }

        // Remove previous image if it was replaced
        if ($oldName !== '' && basename($oldName) !== $newFile) {
            $oldFile = rtrim(IMAGE_PATH, '/\\') . '/'
                     . basename(str_replace('\\', '/', $oldName));

            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        $updateset[$dbField] = $newFile;
    }
}

// ------------------------------------------------------------------
// Apply database updates
// ------------------------------------------------------------------
if ($updateset !== []) {

    $sets   = [];
    $params = [];

    foreach ($updateset as $col => $val) {

        // Safety: only allow simple column names
        if (!preg_match('/^[a-z0-9_]+$/i', $col)) {
            continue;
        }

        $sets[]   = "`$col` = ?";
        $params[] = $val;
    }

    if ($sets !== []) {

        $params[] = $id;

        DB::run(
            'UPDATE torrents SET ' . implode(', ', $sets) . ' WHERE id = ?',
            $params
        );
    }
}

// ------------------------------------------------------------------
// TMDB + tags
// ------------------------------------------------------------------
if (
    !empty(CONFIG['_TMDBswitch'])
    && isset($updateset['tmdb'])
) {
    TmdbHelper::submit($id, $updateset['tmdb']);
}

$tags = $_POST['tags'] ?? [];

TagsHelper::save_torrent_tags(
    $id,
    is_array($tags) ? $tags : []
);

// ------------------------------------------------------------------
// Log
// ------------------------------------------------------------------
LogsHelper::write(
    'Torrent ' . $id . ' (' . ($updateset['name'] ?? $row['name']) . ') edited by '
    . ($currentUser->username ?? '')
);

redirect('torrent/view/' . $id, __('Success'), 'success');