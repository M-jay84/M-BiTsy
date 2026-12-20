<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Streams a protected attachment for download.
 *
 * Route: /attachment/download/{id}/{hash}
 *
 * - Requires authentication when MEMBERSONLY is enabled.
 * - Validates the file hash to prevent enumeration / IDOR.
 * - Supports both the new structured filename format and the legacy hashed format.
 * - Streams the file with correct MIME type and safe Content-Disposition headers.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Route params
// ------------------------------------------------------------------
$id   = (int) router_param(0, 0);
$hash = (string) router_param(1, '');

// Require login when the site is members-only
if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('authorise/login', __('No Permission'), 'info');
}

// Basic parameter validation
if ($id < 1 || !preg_match('/^[a-f0-9]{50}$/', $hash)) {
    redirect('home', __('Nothing Found'), 'info');
}

// ------------------------------------------------------------------
// Fetch attachment metadata
// ------------------------------------------------------------------
$row = DB::run(
    'SELECT id, content_id, user_id, topicid, filename, file_hash
     FROM attachments
     WHERE id = ?',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

// Verify the provided hash matches the stored one (timing-safe)
if (!$row || !hash_equals((string) $row['file_hash'], $hash)) {
    redirect('home', __('Nothing Found'), 'info');
}

$directory = rtrim(ATTACHMENT_PATH, '/\\');

$userId       = (int) $row['user_id'];
$topicId      = (int) $row['topicid'];
$postId       = (int) $row['content_id'];
$attachmentId = (int) $row['id'];

// Allowed file extensions we will look for on disk
$extensions = [
    'webp', 'jpg', 'jpeg', 'png', 'gif',
    'zip', 'rar',
];

$filepath = '';

// ------------------------------------------------------------------
// New filename format: {userId}.{topicId}.{postId}.{attachmentId}.{ext}
// ------------------------------------------------------------------
$base = $userId . '.' . $topicId . '.' . $postId . '.' . $attachmentId;

foreach ($extensions as $extension) {
    $candidate = $directory . '/' . $base . '.' . $extension;

    if (is_file($candidate)) {
        $filepath = $candidate;
        break;
    }
}

// ------------------------------------------------------------------
// Legacy hashed filename format (fallback)
// ------------------------------------------------------------------
if ($filepath === '') {
    $candidates = [$directory . '/' . $hash . '.data'];

    foreach ($extensions as $extension) {
        $candidates[] = $directory . '/' . $hash . '.' . $extension;
    }

    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            $filepath = $candidate;
            break;
        }
    }
}

if ($filepath === '') {
    redirect('home', __('No File', $hash), 'info');
}

// ------------------------------------------------------------------
// Sanitize filename for the Content-Disposition header
// ------------------------------------------------------------------
$filename = (string) ($row['filename'] ?? 'download');
$filename = str_replace(["\r", "\n", '"'], '', $filename);

if ($filename === '') {
    $filename = 'download';
}

// ------------------------------------------------------------------
// Detect MIME type from the actual file contents
// ------------------------------------------------------------------
$mime = 'application/octet-stream';

if (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);

    if ($finfo !== false) {
        $detected = finfo_file($finfo, $filepath);

        if (is_string($detected) && $detected !== '') {
            $mime = $detected;
        }
    }
}

// Clear any previous output buffers so headers and binary data are clean
while (ob_get_level() > 0) {
    ob_end_clean();
}

// ------------------------------------------------------------------
// Send download headers and stream the file
// ------------------------------------------------------------------
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($filepath));
header(
    'Content-Disposition: attachment; filename="' . $filename .
    '"; filename*=UTF-8\'\'' . rawurlencode($filename)
);
header('X-Content-Type-Options: nosniff');

readfile($filepath);
exit;