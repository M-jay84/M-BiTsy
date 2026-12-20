<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Upload / replace a user avatar.
 *
 * Route: /profilechange/avatar/{userId}
 *
 * Owner or staff only. Max dimensions 130×130.
 * Cleans up old avatar files with different extensions.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();
$userId      = (int) router_param(0, 0);

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if ($userId < 1) {
    redirect('home', __('Missing ID'), 'info');
}

if (!Auth::isStaff() && (int) $currentUser->id !== $userId) {
    redirect('profile/view/' . $userId, __('No Permission'), 'info');
}

if (!is_post()) {
    redirect('profile/view/' . $userId, __('Missing Form Data'), 'info');
}

if (!csrf_verify()) {
    redirect('profile/view/' . $userId, __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Validate uploaded file
// ------------------------------------------------------------------
if (
    !isset($_FILES['file'])
    || (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
) {
    redirect('profile/view/' . $userId, __('Missing Form Data'), 'info');
}

$tmpFile = (string) $_FILES['file']['tmp_name'];

if (!is_uploaded_file($tmpFile)) {
    redirect('profile/view/' . $userId, __('Action Failed'), 'info');
}

$allowed   = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$imageInfo = @getimagesize($tmpFile);

if (!$imageInfo || !in_array($imageInfo['mime'] ?? '', $allowed, true)) {
    redirect('profile/view/' . $userId, __('Invalid Filetype Image'), 'info');
}

// ------------------------------------------------------------------
// Save resized avatar
// ------------------------------------------------------------------
$avatarFile = save_image(
    $tmpFile,
    AVATAR_PATH,
    (string) $userId,
    130,
    130
);

if ($avatarFile === false) {
    redirect('profile/view/' . $userId, __('Error Image Upload'), 'info');
}

DB::run(
    'UPDATE users SET avatar = ? WHERE id = ?',
    [$avatarFile, $userId]
);

// ------------------------------------------------------------------
// Remove old versions with different extensions
// ------------------------------------------------------------------
$newFile = rtrim(AVATAR_PATH, '/\\') . '/' . $avatarFile;

foreach (['jpg', 'jpeg', 'png', 'gif', 'webp'] as $extension) {
    $oldFile = rtrim(AVATAR_PATH, '/\\') . '/' . $userId . '.' . $extension;

    if ($oldFile !== $newFile && is_file($oldFile)) {
        @unlink($oldFile);
    }
}

redirect('profile/view/' . $userId, __('Up Avatar') . ' OK', 'success');