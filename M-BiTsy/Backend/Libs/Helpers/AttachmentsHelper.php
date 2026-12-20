<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\Auth;
use Backend\Libs\DB;
use PDO;
use PDOException;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Forum attachment storage and cleanup.
 *
 * Filename schemes on disk:
 *   New: {userId}.{topicId}.{postId}.{attachmentId}.{ext}
 *   Old: {file_hash}.data | {file_hash}.{ext}
 *
 * Allowed extensions: webp, jpg, jpeg, png, gif, zip, rar.
 */
class AttachmentsHelper
{
    /** Extensions we accept for upload / lookup. */
    /** @var list<string> */
    private const EXTENSIONS = [
        'webp', 'jpg', 'jpeg', 'png', 'gif',
        'zip', 'rar',
    ];

    /** Expected MIME type per image extension (byte verification). */
    /** @var array<string, string> */
    private const IMAGE_MIMES = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
    ];

    // =========================================================================
    // 1. Locate file on disk
    // =========================================================================

    /**
     * Locate an attachment on disk (new naming first, then legacy hash names).
     *
     * @param array<string, mixed> $row attachments table row
     * @return string Absolute path, or '' when not found
     */
    private static function findFile(array $row): string
    {
        $directory = rtrim((string) ATTACHMENT_PATH, '/\\');

        $userId       = (int) ($row['user_id'] ?? 0);
        $topicId      = (int) ($row['topicid'] ?? 0);
        $postId       = (int) ($row['content_id'] ?? 0);
        $attachmentId = (int) ($row['id'] ?? 0);

        // New scheme: userid.topicid.postid.attachmentid.ext
        if ($userId > 0 && $topicId > 0 && $postId > 0 && $attachmentId > 0) {
            $base = $userId . '.' . $topicId . '.' . $postId . '.' . $attachmentId;

            foreach (self::EXTENSIONS as $extension) {
                $file = $directory . '/' . $base . '.' . $extension;

                if (is_file($file)) {
                    return $file;
                }
            }
        }

        // Legacy hash-based names (32 or 50 hex chars).
        $hash = (string) ($row['file_hash'] ?? '');

        if (!preg_match('/^(?:[a-f0-9]{32}|[a-f0-9]{50})$/i', $hash)) {
            return '';
        }

        $hash     = strtolower($hash);
        $dataFile = $directory . '/' . $hash . '.data';

        if (is_file($dataFile)) {
            return $dataFile;
        }

        foreach (self::EXTENSIONS as $extension) {
            $file = $directory . '/' . $hash . '.' . $extension;

            if (is_file($file)) {
                return $file;
            }
        }

        return '';
    }

    // =========================================================================
    // 2. Delete
    // =========================================================================

    /**
     * Delete attachments for a post (byPost=true) or an entire topic.
     *
     * Removes both DB rows and any matching files on disk (new + legacy names).
     */
    public static function deleteAll(int $id, bool $byPost = false): void
    {
        if ($id < 1) {
            return;
        }

        $sql = $byPost
            ? 'SELECT * FROM attachments WHERE content_id = ?'
            : 'SELECT * FROM attachments WHERE topicid = ?';

        $rows = DB::run($sql, [$id])->fetchAll(PDO::FETCH_ASSOC);

        if ($rows === []) {
            return;
        }

        $directory = rtrim((string) ATTACHMENT_PATH, '/\\');

        foreach ($rows as $row) {
            // Primary path (new or legacy via findFile).
            $file = self::findFile($row);

            if ($file !== '' && is_file($file)) {
                @unlink($file);
            }

            // Sweep any remaining legacy hash files for this row.
            $hash = strtolower((string) ($row['file_hash'] ?? ''));

            if (preg_match('/^(?:[a-f0-9]{32}|[a-f0-9]{50})$/', $hash)) {
                foreach (array_merge(['data'], self::EXTENSIONS) as $extension) {
                    $oldFile = $directory . '/' . $hash . '.' . $extension;

                    if (is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }
            }

            DB::run('DELETE FROM attachments WHERE id = ?', [(int) $row['id']]);
        }
    }

        /**
     * Delete selected attachments belonging to one post.
     *
     * @param list<int> $attachmentIds
     */
    public static function deleteSelected(array $attachmentIds, int $postId): void
    {
        if ($postId < 1 || $attachmentIds === []) {
            return;
        }

        $directory = rtrim((string) ATTACHMENT_PATH, '/\\');

        foreach (array_unique(array_map('intval', $attachmentIds)) as $attachmentId) {
            if ($attachmentId < 1) {
                continue;
            }

            // Only retrieve attachments belonging to this post.
            $row = DB::run(
                'SELECT * FROM attachments WHERE id = ? AND content_id = ? LIMIT 1',
                [$attachmentId, $postId]
            )->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                continue;
            }

            // Remove the actual stored file.
            $file = self::findFile($row);

            if ($file !== '' && is_file($file)) {
                @unlink($file);
            }

            // Also remove any remaining legacy hash files.
            $hash = strtolower((string) ($row['file_hash'] ?? ''));

            if (preg_match('/^(?:[a-f0-9]{32}|[a-f0-9]{50})$/', $hash)) {
                foreach (array_merge(['data'], self::EXTENSIONS) as $extension) {
                    $oldFile = $directory . '/' . $hash . '.' . $extension;

                    if (is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }
            }

            DB::run(
                'DELETE FROM attachments WHERE id = ? AND content_id = ?',
                [$attachmentId, $postId]
            );
        }
    }
    
    // =========================================================================
    // 3. List for a post
    // =========================================================================

    /**
     * Attachments for a single post, with disk / mime metadata for the UI.
     *
     * @return list<array<string, mixed>>
     */
    public static function getAttachments(int $contentId): array
    {
        if ($contentId < 1) {
            return [];
        }

        $rows = DB::run(
            'SELECT id, content_id, user_id, topicid, filename, file_hash, file_size
             FROM attachments
             WHERE content_id = ?
             ORDER BY id ASC',
            [$contentId]
        )->fetchAll(PDO::FETCH_ASSOC);

        $out = [];

        foreach ($rows as $row) {
            $file    = self::findFile($row);
            $mime    = '';
            $isImage = false;

            // Detect image MIME from the actual file bytes when possible.
            if ($file !== '') {
                $info = @getimagesize($file);

                if ($info && !empty($info['mime'])) {
                    $mime    = (string) $info['mime'];
                    $isImage = in_array($mime, [
                        'image/jpeg',
                        'image/png',
                        'image/gif',
                        'image/webp',
                    ], true);
                }
            }

            $extension       = strtolower(pathinfo((string) $row['filename'], PATHINFO_EXTENSION));
            $storedExtension = $file !== ''
                ? strtolower(pathinfo($file, PATHINFO_EXTENSION))
                : '';

            // Map legacy .data images to a real extension via MIME.
            if ($storedExtension === 'data' && $mime !== '') {
                $storedExtension = match ($mime) {
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/gif'  => 'gif',
                    'image/webp' => 'webp',
                    default      => 'data',
                };
            }

            $out[] = [
                'id'               => (int) $row['id'],
                'content_id'       => (int) $row['content_id'],
                'user_id'          => (int) $row['user_id'],
                'topicid'          => (int) $row['topicid'],
                'filename'         => (string) $row['filename'],
                'file_hash'        => (string) $row['file_hash'],
                'file_size'        => (int) $row['file_size'],
                'extension'        => $extension,
                'stored_extension' => $storedExtension,
                'mime'             => $mime,
                'is_image'         => $isImage,
                'is_archive'       => in_array($extension, ['zip', 'rar'], true),
                'data_path'        => $file,
                'has_data'         => $file !== '',
            ];
        }

        return $out;
    }

    // =========================================================================
    // 4. Upload
    // =========================================================================

    /**
     * Upload attachments for a forum post from $_FILES['file'].
     *
     * Expected $data keys: postid, topicid.
     * Images go through save_image() (resize + optional WebP); archives are moved as-is.
     *
     * @param array{postid?: int, topicid?: int} $data
     */
    public static function set_attachment(array $data = []): void
    {
        // Expect multi-file input named "file".
        if (empty($_FILES['file']['name']) || !is_array($_FILES['file']['name'])) {
            return;
        }

        $postId  = (int) ($data['postid'] ?? 0);
        $topicId = (int) ($data['topicid'] ?? 0);
        $userId  = Auth::id();

        if ($postId < 1 || $topicId < 1 || $userId < 1) {
            return;
        }

        $names  = $_FILES['file']['name'];
        $temps  = $_FILES['file']['tmp_name'] ?? [];
        $sizes  = $_FILES['file']['size'] ?? [];
        $errors = $_FILES['file']['error'] ?? [];

        $directory = rtrim((string) ATTACHMENT_PATH, '/\\');

        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            return;
        }

        foreach ($names as $k => $originalName) {
            $fileName = basename((string) $originalName);

            if ($fileName === '') {
                continue;
            }

            if ((int) ($errors[$k] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }

            $sourcePath = (string) ($temps[$k] ?? '');
            $fileSize   = (int) ($sizes[$k] ?? 0);

            if ($sourcePath === '' || !is_uploaded_file($sourcePath) || $fileSize < 1) {
                continue;
            }

            $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if (!in_array($extension, self::EXTENSIONS, true)) {
                redirect('forum/view', __('Invalid image extension'), 'info');
            }

            // Verify image bytes match the declared extension.
            if (isset(self::IMAGE_MIMES[$extension])) {
                $imageInfo = @getimagesize($sourcePath);

                if (
                    !$imageInfo
                    || ($imageInfo['mime'] ?? '') !== self::IMAGE_MIMES[$extension]
                ) {
                    redirect('forum/view', __('Invalid image mime'), 'info');
                }
            }

            // Unique hash kept for legacy column compatibility.
            $hash = bin2hex(random_bytes(25));

            try {
                DB::run(
                    'INSERT INTO attachments
                        (content_id, user_id, upload_date, filename, file_size, file_hash, topicid)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [
                        $postId,
                        $userId,
                        (int) (time() ?? time()),
                        $fileName,
                        $fileSize,
                        $hash,
                        $topicId,
                    ]
                );

                $attachmentId = (int) DB::run(
                    'SELECT id FROM attachments WHERE file_hash = ? LIMIT 1',
                    [$hash]
                )->fetchColumn();
            } catch (PDOException) {
                continue;
            }

            if ($attachmentId < 1) {
                DB::run('DELETE FROM attachments WHERE file_hash = ?', [$hash]);
                continue;
            }

            // New on-disk name includes the attachment id.
            $base      = $userId . '.' . $topicId . '.' . $postId . '.' . $attachmentId;
            $savedFile = false;

            if (isset(self::IMAGE_MIMES[$extension]) && function_exists('save_image')) {
                // Resize + optional WebP conversion.
                $savedFile = save_image(
                    $sourcePath,
                    (string) ATTACHMENT_PATH,
                    $base,
                    1600,
                    1600
                );
            } else {
                // Archives / non-image: move as-is.
                $target    = $directory . '/' . $base . '.' . $extension;
                $savedFile = move_uploaded_file($sourcePath, $target)
                    ? basename($target)
                    : false;
            }

            // Roll back the DB row if the file did not land on disk.
            if ($savedFile === false) {
                DB::run('DELETE FROM attachments WHERE id = ?', [$attachmentId]);
            }
        }
    }
}