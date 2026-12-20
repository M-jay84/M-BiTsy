<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\DB;
use PDO;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Torrent tags (many-to-many).
 *
 * Tables:
 *   tags       (id, name, colour, type)
 *   torrenttag (torrent_id, tag_id)
 *
 * Max 5 tags per torrent (enforced in save_torrent_tags).
 */
class TagsHelper
{
    // =========================================================================
    // 1. Queries
    // =========================================================================

    /**
     * All tags of a given type (default: torrent).
     *
     * @return list<array<string, mixed>>
     */
    public static function get_all_tags(string $type = 'torrent'): array
    {
        return DB::run(
            'SELECT * FROM tags WHERE type = ? ORDER BY name ASC',
            [$type]
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Tags attached to one torrent.
     *
     * @return list<array{id: int|string, name: string, colour: string}>
     */
    public static function get_torrent_tags(int $torrentId): array
    {
        if ($torrentId < 1) {
            return [];
        }

        return DB::run(
            'SELECT t.id, t.name, t.colour
             FROM torrenttag tt
             JOIN tags t ON t.id = tt.tag_id
             WHERE tt.torrent_id = ?
             ORDER BY t.name ASC',
            [$torrentId]
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // =========================================================================
    // 2. UI
    // =========================================================================

    /**
     * Checkbox tag picker for upload / edit forms.
     *
     * @param list<int> $selectedIds Currently selected tag ids
     */
    public static function render_tag_picker(array $selectedIds = []): void
    {
        $allTags     = self::get_all_tags();
        $selectedIds = array_map('intval', $selectedIds);

        if ($allTags === []) {
            echo '<p class="text-muted">' . e(__('No tags available.')) . '</p>';
            return;
        }
        ?>
        <div class="form-group">
            <label><?= e(__('Tags')) ?> <small class="text-muted">(max 5)</small></label>
            <div id="tag-picker" class="tag-picker">
                <?php foreach ($allTags as $tag) : ?>
                    <?php
                    $tagId      = (int) ($tag['id'] ?? 0);
                    $isSelected = in_array($tagId, $selectedIds, true);
                    ?>
                    <label class="tag-badge <?= $isSelected ? 'active' : '' ?>"
                           style="--tag-color: <?= e((string) ($tag['colour'] ?? '#666')) ?>">
                        <input type="checkbox"
                               name="tags[]"
                               value="<?= $tagId ?>"
                               <?= $isSelected ? 'checked' : '' ?>
                               hidden>
                        <?= e((string) ($tag['name'] ?? '')) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Read-only tag badges on a torrent detail page.
     */
    public static function render_torrent_tags(int $torrentId): void
    {
        $tags = self::get_torrent_tags($torrentId);

        if ($tags === []) {
            return;
        }
        ?>
        <div class="torrent-tags mt-2">
            <?php foreach ($tags as $tag) : ?>
                <a href="<?= e(url('tag/index/' . rawurlencode((string) ($tag['name'] ?? '')))) ?>"
                   class="tag-badge active"
                   style="--tag-color: <?= e((string) ($tag['colour'] ?? '#666')) ?>">
                    <?= e((string) ($tag['name'] ?? '')) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php
    }

    // =========================================================================
    // 3. Save
    // =========================================================================

    /**
     * Replace all tags on a torrent (delete + re-insert, max 5).
     *
     * @param list<int|string> $tagIds
     */
    public static function save_torrent_tags(int $torrentId, array $tagIds): void
    {
        if ($torrentId < 1) {
            return;
        }

        // Sanitise: positive ints only, unique, max 5.
        $tagIds = array_values(array_unique(array_filter(
            array_map(static fn ($v): int => (int) $v, $tagIds),
            static fn (int $id): bool => $id > 0
        )));
        $tagIds = array_slice($tagIds, 0, 5);

        DB::run('DELETE FROM torrenttag WHERE torrent_id = ?', [$torrentId]);

        foreach ($tagIds as $tagId) {
            DB::run(
                'INSERT INTO torrenttag (torrent_id, tag_id) VALUES (?, ?)',
                [$torrentId, $tagId]
            );
        }
    }
}