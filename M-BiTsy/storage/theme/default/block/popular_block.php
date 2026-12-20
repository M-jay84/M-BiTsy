<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: posters from popular category IDs.
 *
 * Category list (array or CSV string).
 * Sorted by current activity (seeders + leechers), max 10.
 *
 * Image preference: image1 → image2 → poster.
 * Permission: view_torrents must not be 'no'.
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

// Accept array or "1,2,3" string of cat ids.
$cats = [1, 2, 3];

if ($cats === []) {
    return;
}

$placeholders = implode(',', array_fill(0, count($cats), '?'));

$rows = DB::run(
    "SELECT torrents.id, torrents.name, torrents.image1, torrents.image2, torrents.poster,
            torrents.tmdb, categories.name AS cat_name, categories.parent_cat AS cat_parent
     FROM torrents
     LEFT JOIN categories ON torrents.category = categories.id
     WHERE banned = 'no'
       AND visible = 'yes'
       AND category IN ($placeholders)
     ORDER BY torrents.seeders + torrents.leechers DESC
     LIMIT 10",
    $cats
)->fetchAll(PDO::FETCH_ASSOC);

if ($rows === []) {
    return;
}

block_begin(__('Popular'));
?>
<table>
    <tr>
        <?php
        $i = 0;
        $n = count($rows);

        foreach ($rows as $r) {
            $file = (string) ($r['image1'] ?? '');
            if ($file === '') {
                $file = (string) ($r['image2'] ?? '');
            }
            if ($file === '') {
                $file = (string) ($r['poster'] ?? '');
            }

            $href = e(url('torrent/view/' . (int) $r['id']));
            $img  = e(data_uri(IMAGE_PATH . '/' . basename($file)) ?? '');

            echo '<td>';
            echo '<a href="' . $href . '">';
            echo '<img src="' . $img . '" height="100" width="80" alt="">';
            echo '</a>';
            echo '</td>';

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