<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: grid of recent torrent poster images (max 8).
 *
 * Image preference: image1 → image2 → poster.
 * Rows with no usable image are still linked (broken-img fallback is OK).
 *
 * Permission: view_torrents must not be 'no'.
 * Guests on MEMBERSONLY sites are skipped.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    return;
}

$current_user = Auth::user();

if (($current_user->view_torrents ?? '') === 'no') {
    return;
}

$rows = DB::run(
    "SELECT torrents.id, torrents.poster, torrents.image1, torrents.image2
     FROM torrents
     WHERE visible = ? AND banned = ?
     ORDER BY torrents.id DESC
     LIMIT 8",
    ['yes', 'no']
)->fetchAll(PDO::FETCH_ASSOC);

if ($rows === []) {
    return;
}

block_begin(__('New Posters'));
?>
<table>
    <tr>
        <?php
        $i = 0;
        $n = count($rows);

        foreach ($rows as $r) {
            // Prefer image1, then image2, then poster field.
            $file = (string) ($r['image1'] ?? '');
            if ($file === '') {
                $file = (string) ($r['image2'] ?? '');
            }
            if ($file === '') {
                $file = (string) ($r['poster'] ?? '');
            }

            $img  = e(data_uri(IMAGE_PATH . '/' . basename($file)) ?? 
                      url('storage/theme/default/images/misc/default_avatar.webp'));
            $href = e(url('torrent/view/' . (int) $r['id']));

            echo '<td>';
            echo '<a href="' . $href . '">';
            echo '<img src="' . $img . '" height="100" width="80" alt="">';
            echo '</a>';
            echo '</td>';

            // Two posters per row.
            $i++;
            if ($i % 2 === 0 && $i < $n) {
                echo '</tr><tr>';
            }
        }
        ?>
    </tr>
</table>
<?php
block_end();