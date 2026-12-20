<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Torrent details page.
 *
 * Route: /torrent/view/{id}/{action?}
 *
 * Actions: hit (view counter), bump (staff bump to top).
 * Shows stats, tags, ratings, likes, edit/delete modals, external scrape info.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\BookmarksHelper;
use Backend\Libs\Helpers\LikesHelper;
use Backend\Libs\Helpers\RatingsHelper;
use Backend\Libs\Helpers\TagsHelper;
use Backend\Libs\Helpers\TmdbHelper;
use Backend\Libs\Torrents\Scraper;

$currentUser = Auth::user();
$id          = (int) router_param(0, 0);
$action      = (string) router_param(1, '');

// ------------------------------------------------------------------
// Basic access checks
// ------------------------------------------------------------------
if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if ($id < 1) {
    redirect('torrents/browse', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Load torrent (+ category, language, owner)
// ------------------------------------------------------------------
$torrent = DB::run(
    "SELECT torrents.*,
            IF(torrents.numratings < 2, NULL, ROUND(torrents.ratingsum / torrents.numratings, 1)) AS rating,
            categories.id AS cat_id, categories.name AS cat_name,
            categories.parent_cat AS cat_parent,
            torrentlang.name AS lang_name, torrentlang.image AS lang_image,
            users.username, users.privacy
     FROM torrents
     LEFT JOIN categories ON torrents.category = categories.id
     LEFT JOIN torrentlang ON torrents.torrentlang = torrentlang.id
     LEFT JOIN users ON torrents.owner = users.id
     WHERE torrents.id = ?",
    [$id]
)->fetch(PDO::FETCH_ASSOC);

// Staff can inspect banned torrents; everyone else is redirected.
if (
    !$torrent
    || (
        ($torrent['banned'] ?? '') === 'yes'
        && ($currentUser->edit_torrents ?? '') !== 'yes'
    )
) {
    redirect('home', __('Torrent Not Found'), 'info');
}

// Permission: need view_torrents unless owner or staff.
if (
    ($currentUser->view_torrents ?? '') !== 'yes'
    && !empty(CONFIG['MEMBERSONLY'])
    && (int) ($torrent['owner'] ?? 0) !== (int) ($currentUser->id ?? 0)
    && ($currentUser->edit_torrents ?? '') !== 'yes'
) {
    redirect('home', __('No Torrent View'), 'info');
}

// ------------------------------------------------------------------
// Actions: hit (view counter) / bump (staff only)
// ------------------------------------------------------------------
if ($action === 'hit') {
    $viewKey = 't_' . $id;

    if (empty($_SESSION[$viewKey])) {
        DB::run('UPDATE torrents SET views = views + 1 WHERE id = ?', [$id]);
        $_SESSION[$viewKey] = 1;
    }

    redirect('torrent/view/' . $id);
}

if ($action === 'bump') {
    if (($currentUser->edit_torrents ?? '') !== 'yes') {
        redirect('home', __('No Permission'), 'info');
    }

    DB::run(
        'UPDATE torrents SET added = ? WHERE id = ?',
        [date('Y-m-d H:i:s'), $id]
    );

    redirect('torrent/view/' . $id, __('Action Complete'), 'success');
}

// ------------------------------------------------------------------
// Local speed (internal torrents with activity)
// ------------------------------------------------------------------
$totalSpeed = __('No Activity');

if (
    (int) $torrent['leechers'] >= 1
    && (int) $torrent['seeders'] >= 1
    && ($torrent['external'] ?? '') !== 'yes'
) {
    $speed = DB::run(
        "SELECT (SUM(p.downloaded)) / (UNIX_TIMESTAMP(NOW()) - UNIX_TIMESTAMP(t.added)) AS totalspeed
         FROM torrents AS t
         LEFT JOIN peers AS p ON t.id = p.torrent
         WHERE p.seeder = 'no' AND p.torrent = ?
         GROUP BY t.id
         LIMIT 1",
        [$id]
    )->fetchColumn();

    if ($speed > 0) {
        $totalSpeed = mksize((int) $speed) . '/s';
    }
}

// ------------------------------------------------------------------
// External torrent scraper status
// ------------------------------------------------------------------
$scraperHtml = '';

if (($torrent['external'] ?? '') === 'yes') {
    $scrapeInterval = 2 * 24 * 60 * 60; // 2 days

    $lastScrape = !empty($torrent['last_scrape'])
        ? strtotime($torrent['last_scrape'] . ' UTC')
        : 0;

    // Scrape again if the interval has elapsed
    if ($lastScrape === false || (time() - $lastScrape) >= $scrapeInterval) {
        Scraper::ScrapeId((int) $id);
        $lastScrape = time();
    }

    $nextScrape = $lastScrape + $scrapeInterval;

    $scraperHtml = '<div class="mb-2">'
        . '<b>' . e(__('External Torrent')) . '</b><br>'
        . '<span style="color:#fbbf24">'
        . '<b>Next scrape: ' . e(date('d/m/Y H:i', $nextScrape)) . '</b>'
        . '</span></div>';
}

// ------------------------------------------------------------------
// TMDB / extra data, ratings, bookmarks, dropdown data
// ------------------------------------------------------------------
// ------------------------------------------------------------------
// TMDB / extra data, ratings, bookmarks, dropdown data
// ------------------------------------------------------------------
$mediaData = [];

if (!empty(CONFIG['_TMDBswitch'])) {
    $mediaData = TmdbHelper::getDetails($id) ?: [];

    // Override torrent fields when TMDB has a non-empty value
    if (!empty($mediaData) && is_array($mediaData)) {
        $overrides = [
            'name'     => ['name', 'title'],
            'descr'    => ['descr', 'plot'],
            'image1'   => ['poster', 'image'],   // prefer TMDB poster as image1 if empty locally
        ];

        foreach ($overrides as $torrentKey => $tmdbKeys) {
            foreach ((array) $tmdbKeys as $tmdbKey) {
                if (!empty($mediaData[$tmdbKey])) {
                    // Only override image1 when local image is missing
                    if ($torrentKey === 'image1' && !empty($torrent['image1'])) {
                        break;
                    }
                    $torrent[$torrentKey] = $mediaData[$tmdbKey];
                    break;
                }
            }
        }
    }
}

$userId = (int) ($currentUser->id ?? 0);

$bookmark     = BookmarksHelper::toggleLink($torrent['id']);
$ratingScore  = RatingsHelper::overall($torrent['id'], $torrent['ratingsum'], $torrent['numratings']);
$ratingUser   = RatingsHelper::rate($torrent['id']);

$languages = DB::run(
    'SELECT id, name FROM torrentlang ORDER BY sort_index, id'
)->fetchAll(PDO::FETCH_ASSOC);

$categories = DB::run(
    'SELECT id, name, parent_cat FROM categories ORDER BY parent_cat ASC, name ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$currentCat  = (int) ($torrent['cat_id'] ?? $torrent['category'] ?? 0);
$currentLang = (int) ($torrent['torrentlang'] ?? 0);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
$pageTitle = __('Torrent Details For') . ' ' . ($torrent['name'] ?? '');

theme_header(strip_tags($pageTitle));
block_begin($pageTitle);
render_flash();
?>

<!-- === Action buttons (download / magnet / report / bookmark / reseed / bump) === -->
<p class="torrent-actions">
    <a href="<?= e(url('torrents/download/' . $torrent['id'])) ?>" class="ttbtn">
        <i class="fa fa-download" style="color:#4ade80"></i> <?= e(__('Download')) ?>
    </a>

    <?php if (($torrent['external'] ?? '') === 'yes' && !empty($torrent['info_hash'])) :
        $magnet = 'magnet:?xt=urn:btih:' . rawurlencode((string) $torrent['info_hash'])
            . '&dn=' . rawurlencode((string) ($torrent['filename'] ?? $torrent['name'] ?? ''));
    ?>
        <a href="<?= e($magnet) ?>" class="ttbtn" title="Magnet">
            <i class="fa fa-magnet" style="color:#4ade80"></i> <?= e(__('Magnet')) ?>
        </a>
    <?php endif; ?>

    <span class="float-right">
        <?php if ($userId) : ?>
            <a href="#" class="ttbtn"
                onclick="document.getElementById('reportModal').classList.add('open'); return false;">
                <i class="fa-regular fa-flag"></i> <?= e(__('Report')) ?>
            </a>
            <?= $bookmark ?>
        <?php endif; ?>

        <?php if ((int) $torrent['seeders'] <= 1) : ?>
            <a href="<?= e(url('torrents/reseed/' . $torrent['id'])) ?>" class="ttbtn">
                <i class="fa-solid fa-arrow-rotate-left"></i> <?= e(__('Reseed')) ?>
            </a>
        <?php endif; ?>

        <?php if (($currentUser->edit_torrents ?? '') === 'yes') : ?>
            <a href="<?= e(url('torrent/view/' . $torrent['id'] . '/bump')) ?>" class="ttbtn">
                <i class="fa-solid fa-arrow-up-wide-short"></i> <?= e(__('Bump')) ?>
            </a>
        <?php endif; ?>
    </span>
</p>
<!-- === /Action buttons === -->

<div class="torrent-layout border-box">

    <!-- ==========================================================
         FIRST COLUMN: IMAGES
    =========================================================== -->
    <div class="torrent-side">

        <?php if (!empty($torrent['image1'])) : ?>
            <div class="torrent-poster mb-3">
                <a href="#"
                    onclick="document.getElementById('imagesModal').classList.add('open'); return false;">
                    <img src="<?= e(data_uri(IMAGE_PATH . '/' . $torrent['image1'])) ?>" alt="">
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($torrent['image2'])) : ?>
            <div class="torrent-poster mb-3">
                <a href="#"
                    onclick="document.getElementById('imagesModal').classList.add('open'); return false;">
                    <img src="<?= e(data_uri(IMAGE_PATH . '/' . $torrent['image2'])) ?>" alt="">
                </a>
            </div>
        <?php endif; ?>

    </div>
    <!-- === /FIRST COLUMN: IMAGES === -->

    <!-- ==========================================================
         SECOND COLUMN: ACTIVITY AND STATS
    =========================================================== -->
    <div class="torrent-main">

        <dl class="detail-list">

            <dt><?= e(__('Seeders')) ?></dt>
            <dd><?= number_format((int) $torrent['seeders']) ?></dd>

            <dt><?= e(__('Leechers')) ?></dt>
            <dd><?= number_format((int) $torrent['leechers']) ?></dd>

            <dt><?= e(__('Health')) ?></dt>
            <dd>
                <img src="<?= e(url('storage/theme/default/images/health/health_'
                                . health($torrent['leechers'], $torrent['seeders']) . '.webp')) ?>" alt="">
            </dd>

            <dt><?= e(__('Added')) ?></dt>
            <dd><?= e(date('j F y', strtotime(user_timezone_date($torrent['added'] ?? '')))) ?></dd>

            <dt><?= e(__('Uploader')) ?></dt>
            <dd>
                <?php
                $isAnon = ($torrent['anon'] ?? '') === 'yes';

                $isOwnerOrStaff = Auth::check() && (
                    (int) ($currentUser->id ?? 0) === (int) ($torrent['owner'] ?? 0)
                    || ($currentUser->edit_torrents ?? '') === 'yes'
                    || Auth::isStaff()
                );

                if ($isAnon && !$isOwnerOrStaff) {
                    echo e(__('Anon'));
                } elseif (!empty($torrent['owner'])) {
                    echo '<a href="' . e(url('profile/view/' . (int) $torrent['owner'])) . '">'
                        . coloredname((int) $torrent['owner'])
                        . '</a>';
                } else {
                    echo e(__('System'));
                }
                ?>
            </dd>

            <dt><?= e(__('Views')) ?></dt>
            <dd><?= number_format((int) $torrent['views']) ?></dd>

            <dt><?= e(__('Hits')) ?></dt>
            <dd><?= number_format((int) $torrent['hits']) ?></dd>

            <dt><?= e(__('Completed')) ?></dt>
            <dd>
                <?= number_format((int) $torrent['times_completed']) ?>

                <?php if (($torrent['external'] ?? '') !== 'yes' && (int) $torrent['times_completed'] > 0) : ?>
                    <a href="<?= e(url('snatch/view/' . $torrent['id'] . '/complete')) ?>">
                        <?= e(__('Whos Completed')) ?>
                    </a>
                <?php endif; ?>
            </dd>

            <?php if (($torrent['external'] ?? '') !== 'yes') : ?>
                <dt><?= e(__('Speed')) ?></dt>
                <dd><?= e($totalSpeed) ?></dd>
            <?php endif; ?>

        </dl>

        <div class="mt-3">
            <?php TagsHelper::render_torrent_tags((int) $torrent['id']); ?>
        </div>

    </div>
    <!-- === /SECOND COLUMN: ACTIVITY AND STATS === -->

    <!-- ==========================================================
         THIRD COLUMN: TORRENT DETAILS
    =========================================================== -->
    <div class="torrent-details">

        <dl class="detail-list">

            <dt><?= e(__('Category')) ?></dt>
            <dd><?= e(($torrent['cat_parent'] ?? '') . ' / ' . ($torrent['cat_name'] ?? '')) ?></dd>

            <dt><?= e(__('Lang')) ?></dt>
            <dd><?= e($torrent['lang_name'] ?? '') ?></dd>

            <dt><?= e(__('Size')) ?></dt>
            <dd><?= mksize($torrent['size'] ?? 0) ?></dd>

            <dt><?= e(__('Protocol')) ?></dt>
            <dd><?= e($torrent['protocol'] ?? '--') ?></dd>

            <dt><?= e(__('Files')) ?></dt>
            <dd>
                <a href="#"
                    onclick="document.getElementById('filesModal').classList.add('open'); return false;">
                    <i class="fa fa-file"></i>
                </a>
            </dd>

            <dt>
                <a href="#"
                    onclick="document.getElementById('nfoModal').classList.add('open'); return false;">
                    <?= e(__('NFO')) ?>
                </a>
            </dt>
            <dd><?= e($torrent['nfo'] ?? 'no') ?></dd>

            <dt><?= e(__('Comments')) ?></dt>
            <dd>
                <a href="<?= e(url('comment/view/' . $torrent['id'] . '/torrent')) ?>">
                    <?= e(__('Comments')) ?>
                </a>
            </dd>

            <dt><?= e(__('Checked')) ?></dt>
            <dd><?= e(date('j F y', strtotime(user_timezone_date($torrent['last_action'] ?? '')))) ?></dd>

            <?php if (!empty($torrent['tube'])) : ?>
                <dt><?= e(__('YouTube')) ?></dt>
                <dd>
                    <a href="#"
                        onclick="document.getElementById('youtubeModal').classList.add('open'); return false;">
                        <i class="fa fa-film"></i>
                    </a>
                </dd>
            <?php endif; ?>

            <dt><?= e(__('Visible')) ?></dt>
            <dd><?= e(($torrent['visible'] ?? '') === 'yes' ? __('Yes') : __('No')) ?></dd>

            <dt><?= e(__('Banned')) ?></dt>
            <dd><?= e(($torrent['banned'] ?? '') === 'yes' ? __('Yes') : __('No')) ?></dd>

            <dt><?= e(__('Anonymous')) ?></dt>
            <dd><?= e(($torrent['anon'] ?? '') === 'yes' ? __('Yes') : __('No')) ?></dd>

            <dt><?= e(__('Sticky')) ?></dt>
            <dd><?= e(($torrent['sticky'] ?? '') === 'yes' ? __('Yes') : __('No')) ?></dd>

            <dt><?= e(__('VIP')) ?></dt>
            <dd><?= e(($torrent['vip'] ?? '') === 'yes' ? __('Yes') : __('No')) ?></dd>

            <dt><?= e(__('Freeleech')) ?></dt>
            <dd><?= e((string) ($torrent['freeleech'] ?? 0)) ?></dd>

            <?php if (!empty(CONFIG['ALLOWLIKES']) && $userId) : ?>
                <dt><?= LikesHelper::button($torrent['id'], 'torrent', 'like') ?></dt>
                <dd><?= LikesHelper::count($torrent['id'], 'torrent', 'like') ?></dd>

                <dt><?= LikesHelper::button($torrent['id'], 'torrent', 'thanks') ?></dt>
                <dd><?= LikesHelper::count($torrent['id'], 'torrent', 'thanks') ?></dd>
            <?php endif; ?>

        </dl>

        <?= $ratingScore ?><br>
        <?= $ratingUser ?>

    </div>
    <!-- === /THIRD COLUMN: TORRENT DETAILS === -->

</div>

<!-- ==============================================================
     DESCRIPTION BELOW ALL THREE COLUMNS
=============================================================== -->
<div class="torrent-description border-box mt-3">
    <?= format_comment($torrent['descr'] ?? '') ?>
</div>
<!-- === /DESCRIPTION === -->

<!-- ==============================================================
     TMDB / MEDIA METADATA (visible to everyone)
=============================================================== -->
<?php if (!empty($mediaData) && is_array($mediaData)) : ?>
    <div class="torrent-media-info border-box mt-3">
        <h4><?= e(__('Media Information')) ?></h4>

        <dl class="detail-list">
            <?php if (!empty($mediaData['title']) || !empty($mediaData['name'])) : ?>
                <dt><?= e(__('Title')) ?></dt>
                <dd><?= e($mediaData['title'] ?: $mediaData['name']) ?></dd>
            <?php endif; ?>

            <?php if (!empty($mediaData['year']) || !empty($mediaData['date'])) : ?>
                <dt><?= e(__('Year / Date')) ?></dt>
                <dd>
                    <?= e($mediaData['year'] ?? '') ?>
                    <?php if (!empty($mediaData['date']) && ($mediaData['date'] ?? '') !== ($mediaData['year'] ?? '')) : ?>
                        (<?= e($mediaData['date']) ?>)
                    <?php endif; ?>
                </dd>
            <?php endif; ?>

            <?php if (!empty($mediaData['genre'])) : ?>
                <dt><?= e(__('Genre')) ?></dt>
                <dd><?= e($mediaData['genre']) ?></dd>
            <?php endif; ?>

            <?php
            $actorList = TmdbHelper::parseActors(
                (string) ($mediaData['actors'] ?? $mediaData['actor'] ?? ''),
                6
            );
            if ($actorList) :
            ?>
                <dt><?= e(__('Actors')) ?></dt>
                <dd>
                    <div class="tmdb-cast" style="display:flex;flex-wrap:wrap;gap:12px;">
                        <?php foreach ($actorList as $actor) : ?>
                            <div class="tmdb-cast-item" style="width:90px;text-align:center;font-size:12px;line-height:1.3;">
                                <?php if ($actor['image'] !== '') : ?>
                                    <img src="<?= e($actor['image']) ?>"
                                        alt="<?= e($actor['name']) ?>"
                                        width="75" height="113"
                                        loading="lazy"
                                        style="width:75px;height:113px;object-fit:cover;border-radius:6px;display:block;margin:0 auto 4px;background:#222;">
                                <?php else : ?>
                                    <div style="width:75px;height:113px;border-radius:6px;background:#333;margin:0 auto 4px;display:flex;align-items:center;justify-content:center;color:#888;">
                                        <i class="fa fa-user"></i>
                                    </div>
                                <?php endif; ?>
                                <div style="font-weight:600;"><?= e($actor['name']) ?></div>
                                <?php if ($actor['character'] !== '') : ?>
                                    <div style="opacity:0.75;"><?= e($actor['character']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </dd>
            <?php endif; ?>

            <?php if (!empty($mediaData['producer']) || !empty($mediaData['source'])) : ?>
                <dt><?= e(__('Producer / Creator')) ?></dt>
                <dd><?= e($mediaData['producer'] ?: $mediaData['source']) ?></dd>
            <?php endif; ?>

            <?php if (!empty($mediaData['runtime']) || !empty($mediaData['duration'])) : ?>
                <dt><?= e(__('Runtime')) ?></dt>
                <dd><?= e($mediaData['runtime'] ?: $mediaData['duration']) ?></dd>
            <?php endif; ?>

            <?php if (isset($mediaData['season']) && $mediaData['season'] !== null && $mediaData['season'] !== '') : ?>
                <dt><?= e(__('Season')) ?></dt>
                <dd><?= e((string) $mediaData['season']) ?></dd>
            <?php endif; ?>

            <?php if (isset($mediaData['episodes']) && $mediaData['episodes'] !== null && $mediaData['episodes'] !== '') : ?>
                <dt><?= e(__('Episodes')) ?></dt>
                <dd><?= e((string) $mediaData['episodes']) ?></dd>
            <?php endif; ?>

            <?php if (!empty($mediaData['status'])) : ?>
                <dt><?= e(__('Status')) ?></dt>
                <dd><?= e($mediaData['status']) ?></dd>
            <?php endif; ?>

            <?php if (!empty($mediaData['type'])) : ?>
                <dt><?= e(__('Type')) ?></dt>
                <dd><?= e($mediaData['type']) ?></dd>
            <?php endif; ?>

            <?php if (!empty($mediaData['trailer'])) : ?>
                <dt><?= e(__('Trailer')) ?></dt>
                <dd>
                    <a href="<?= e($mediaData['trailer']) ?>" target="_blank" rel="noopener">
                        <?= e(__('Watch Trailer')) ?>
                    </a>
                </dd>
            <?php endif; ?>

            <?php if (!empty($mediaData['url'])) : ?>
                <dt><?= e(__('TMDB')) ?></dt>
                <dd>
                    <a href="<?= e($mediaData['url']) ?>" target="_blank" rel="noopener">
                        <?= e(__('View on TMDB')) ?>
                    </a>
                </dd>
            <?php endif; ?>

            <?php if (!empty($mediaData['id_tmdb'])) : ?>
                <dt><?= e(__('TMDB ID')) ?></dt>
                <dd><?= (int) $mediaData['id_tmdb'] ?></dd>
            <?php endif; ?>
        </dl>

        <?php
        // Optional: show TMDB poster if no local images were uploaded
        $tmdbPoster = $mediaData['poster'] ?? $mediaData['image'] ?? '';
        if ($tmdbPoster && empty($torrent['image1']) && empty($torrent['image2'])) :
        ?>
            <div class="torrent-poster mt-2">
                <img src="<?= e($tmdbPoster) ?>" alt="<?= e($mediaData['title'] ?? $mediaData['name'] ?? '') ?>" style="max-width:220px;">
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<!-- === /TMDB / MEDIA METADATA === -->

<!-- ==============================================================
     ADMIN-ONLY TECHNICAL INFORMATION
=============================================================== -->
<?php if (($currentUser->edit_torrents ?? '') === 'yes') : ?>

    <div class="torrent-admin-details border-box mt-3">

        <h4><?= e(__('Technical Information')) ?></h4>

        <dl class="detail-list">

            <dt><?= e(__('Info Hash v1')) ?></dt>
            <dd><?= e($torrent['info_hash'] ?? '') ?></dd>

            <?php if (!empty($torrent['info_hash2'])) : ?>
                <dt><?= e(__('Info Hash v2')) ?></dt>
                <dd><?= e($torrent['info_hash2']) ?></dd>
            <?php endif; ?>

            <dt><?= e(__('Filename')) ?></dt>
            <dd><?= e($torrent['filename'] ?? '') ?></dd>

            <?php if (!empty($torrent['tmdb'])) : ?>
                <dt><?= e(__('TMDB')) ?></dt>
                <dd><?= e($torrent['tmdb']) ?></dd>
            <?php endif; ?>

            <?php if (!empty($torrent['announce'])) : ?>
                <dt><?= e(__('Primary Announce')) ?></dt>
                <dd><?= e($torrent['announce']) ?></dd>
            <?php endif; ?>

            <?php
            // Decode announcelist (may be JSON or serialized PHP array)
            $announceList = $torrent['announcelist'] ?? '';
            $announceUrls = [];

            if (is_string($announceList) && $announceList !== '') {
                $decoded = json_decode($announceList, true);

                if (is_array($decoded)) {
                    $announceUrls = $decoded;
                } else {
                    $unserialized = @unserialize($announceList, ['allowed_classes' => false]);

                    if (is_array($unserialized)) {
                        $announceUrls = $unserialized;
                    }
                }
            }

            // Flatten nested announce-list structure into a simple list of URLs
            $flattenAnnounces = static function (array $items) use (&$flattenAnnounces): array {
                $urls = [];

                foreach ($items as $item) {
                    if (is_array($item)) {
                        $urls = array_merge($urls, $flattenAnnounces($item));
                    } elseif (is_string($item) && $item !== '') {
                        $urls[] = $item;
                    }
                }

                return $urls;
            };

            $announceUrls = array_values(array_unique($flattenAnnounces($announceUrls)));
            ?>

            <?php if ($announceUrls) : ?>
                <dt><?= e(__('Announce List')) ?></dt>
                <dd>
                    <ol>
                        <?php foreach ($announceUrls as $announceUrl) : ?>
                            <li><?= e($announceUrl) ?></li>
                        <?php endforeach; ?>
                    </ol>
                </dd>
            <?php endif; ?>

        </dl>

    </div>

<?php endif; ?>
<!-- === /ADMIN-ONLY TECHNICAL INFORMATION === -->

<!-- ==============================================================
     ADMIN / OWNER BAR
=============================================================== -->
<div class="torrent-admin-bar mt-3 d-flex justify-content-between align-items-center">

    <div><?= $scraperHtml ?></div>

    <div>
        <?php if (($currentUser->edit_torrents ?? '') === 'yes') : ?>
            <a href="<?= e(url('peers/view/torrent/' . $torrent['id'])) ?>"
                title="<?= e(__('Peers')) ?>" class="ttbtn">
              <i class="fa-regular fa-users-line"></i> <?= e(__('Peers')) ?>
            </a>

            <a href="<?= e(url('snatch/view/' . $torrent['id'] . '/torrent')) ?>"
                title="<?= e(__('Snatchlist')) ?>" class="ttbtn">
                <i class="fa fa-history"></i> <?= e(__('Snatchlist')) ?>
            </a>
        <?php endif; ?>

        <?php if ($userId === (int) $torrent['owner'] || ($currentUser->edit_torrents ?? '') === 'yes') : ?>
            <a href="#"
                onclick="document.getElementById('editModal').classList.add('open'); return false;"
                title="<?= e(__('Edit Torrent')) ?>" class="ttbtn">
                <i class="fa fa-pencil"></i> <?= e(__('Edit')) ?>
            </a>
        <?php endif; ?>

        <?php if (($currentUser->delete_torrents ?? '') === 'yes' || $userId === (int) $torrent['owner']) : ?>
            <a href="#"
                onclick="document.getElementById('deleteModal').classList.add('open'); return false;"
                title="<?= e(__('Del Torrent')) ?>" class="ttbtn">
                <i class="fa fa-trash"></i> <?= e(__('Delete')) ?>
            </a>
        <?php endif; ?>
    </div>

</div>
<!-- === /ADMIN / OWNER BAR === -->

<?php block_end(); ?>

<!-- ===================== MODALS ===================== -->

<!-- === Images modal === -->
<div class="modal" id="imagesModal">
    <div class="modal-dialog modal-wide">
        <div class="modal-content">
            <div class="modal-body text-center">
                <?php if (!empty($torrent['image1'])) : ?>
                    <img src="<?= e(data_uri(IMAGE_PATH . '/' . $torrent['image1'])) ?>" height="250" alt="">
                <?php endif; ?>
                <?php if (!empty($torrent['image2'])) : ?>
                    <img src="<?= e(data_uri(IMAGE_PATH . '/' . $torrent['image2'])) ?>" height="250" alt="">
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="ttbtn"
                    onclick="document.getElementById('imagesModal').classList.remove('open')">
                    <?= e(__('Close')) ?>
                </button>
            </div>
        </div>
    </div>
</div>
<!-- === /Images modal === -->

<!-- === YouTube modal === -->
<div class="modal" id="youtubeModal">
    <div class="modal-dialog modal-wide">
        <div class="modal-content">
            <div class="modal-body">
                <?php if (!empty($torrent['tube'])) : ?>
                    <iframe width="100%" height="410"
                        src="<?= e(str_replace('watch?v=', 'embed/', $torrent['tube'])) ?>"
                        frameborder="0" allowfullscreen></iframe>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="ttbtn"
                    onclick="document.getElementById('youtubeModal').classList.remove('open')">
                    <?= e(__('Close')) ?>
                </button>
            </div>
        </div>
    </div>
</div>
<!-- === /YouTube modal === -->

<!-- === File list modal === -->
<div class="modal" id="filesModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-body">
                <h5 class="text-center mb-3"><?= e(__('File List')) ?></h5>
                <div class="rounded p-2" style="max-height:400px;overflow:auto;">
                    <?php
                    $files = @unserialize($torrent['filelist'] ?? '') ?: [];

                    // Recursive renderer for the nested file-tree structure
                    $renderFiles = function ($items, $depth = 0) use (&$renderFiles): void {
                        foreach ($items as $key => $value) {
                            $indent = str_repeat('&nbsp;&nbsp;&nbsp;', $depth);

                            if (is_array($value)) {
                                echo $indent . e((string) $key) . '<br>';
                                $renderFiles($value, $depth + 1);
                            } else {
                                $size = is_numeric($value) ? mksize((int) $value) : '';
                                echo $indent . e((string) $key) . ' ' . $size . '<br>';
                            }
                        }
                    };

                    $renderFiles($files);
                    ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ttbtn"
                    onclick="document.getElementById('filesModal').classList.remove('open')">
                    <?= e(__('Close')) ?>
                </button>
            </div>
        </div>
    </div>
</div>
<!-- === /File list modal === -->

<!-- === NFO modal === -->
<div class="modal" id="nfoModal">
    <div class="modal-dialog modal-wide">
        <div class="modal-content">
            <div class="modal-body">
                <?php displaynfo($torrent['id']); ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="ttbtn"
                    onclick="document.getElementById('nfoModal').classList.remove('open')">
                    <?= e(__('Close')) ?>
                </button>
            </div>
        </div>
    </div>
</div>
<!-- === /NFO modal === -->

<?php if ($userId) : ?>
    <!-- === Report modal === -->
    <form method="post" action="<?= e(url('report/submit')) ?>">
        <?= csrf_field() ?>
        <div class="modal" id="reportModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-body">
                        <p class="text-center"><?= e(__('Are You Sure Report')) ?> torrent.</p>
                        <input type="hidden" name="id" value="<?= (int) $torrent['id'] ?>">
                        <input type="hidden" name="type" value="torrent">
                        <input class="form-control" type="text" name="reason"
                            placeholder="<?= e(__('Reason')) ?>" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="ttbtn"
                            onclick="document.getElementById('reportModal').classList.remove('open')">
                            <?= e(__('Close')) ?>
                        </button>
                        <button type="submit" class="ttbtn"><?= e(__('Save')) ?></button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- === /Report modal === -->
<?php endif; ?>

<?php if (($currentUser->delete_torrents ?? '') === 'yes' || $userId === (int) $torrent['owner']) : ?>
    <!-- === Delete modal === -->
    <form method="post" action="<?= e(url('torrent/delete')) ?>">
        <?= csrf_field() ?>
        <div class="modal" id="deleteModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-body">
                        <input type="hidden" name="id" value="<?= (int) $torrent['id'] ?>">
                        <input type="hidden" name="torrentname" value="<?= e($torrent['name']) ?>">
                        <div class="text-center">
                            <b><?= e(__('Reason For Delete')) ?></b>
                            <input type="text" class="form-control mt-2" name="delreason" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="ttbtn"
                            onclick="document.getElementById('deleteModal').classList.remove('open')">
                            <?= e(__('Close')) ?>
                        </button>
                        <button type="submit" class="ttbtn ttbtn-danger">
                            <?= e(__('Delete Torrent')) ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- === /Delete modal === -->
<?php endif; ?>

<?php if (($currentUser->edit_torrents ?? '') === 'yes' || $userId === (int) $torrent['owner']) : ?>
    <!-- === Edit modal === -->
    <form method="post" action="<?= e(url('torrent/submit/' . $torrent['id'])) ?>"
        enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="modal" id="editModal">
            <div class="modal-dialog modal-wide">
                <div class="modal-content">
                    <div class="modal-body" style="max-height:80vh;overflow-y:auto;">
                        <input type="hidden" name="id" value="<?= (int) $torrent['id'] ?>">

                        <div class="torrent-edit-grid">
                            <div>
                                <!-- Name -->
                                <div class="form-group">
                                    <label for="edit_name"><b><?= e(__('Name')) ?></b></label>
                                    <input class="form-control" type="text" name="name" id="edit_name"
                                        value="<?= e($torrent['name']) ?>">
                                </div>

                                <!-- Category -->
                                <div class="form-group">
                                    <label for="edit_category"><b><?= e(__('Categories')) ?></b></label>
                                    <select name="category" id="edit_category" class="form-control">
                                        <option value="0"><?= e(__('Choose')) ?></option>
                                        <?php foreach ($categories as $cat) : ?>
                                            <option value="<?= (int) $cat['id'] ?>"
                                                <?= $currentCat === (int) $cat['id'] ? 'selected' : '' ?>>
                                                <?= e(($cat['parent_cat'] ?? '') . ' - ' . ($cat['name'] ?? '')) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Tags -->
                                <?php
                                $selectedTagIds = array_column(
                                    TagsHelper::get_torrent_tags((int) $torrent['id']),
                                    'id'
                                );
                                TagsHelper::render_tag_picker($selectedTagIds);
                                ?>

                                <!-- Language -->
                                <div class="form-group">
                                    <label for="edit_language"><b><?= e(__('Lang')) ?></b></label>
                                    <select name="language" id="edit_language" class="form-control">
                                        <option value="0"><?= e(__('Language')) ?></option>
                                        <?php foreach ($languages as $lang) : ?>
                                            <option value="<?= (int) $lang['id'] ?>"
                                                <?= $currentLang === (int) $lang['id'] ? 'selected' : '' ?>>
                                                <?= e($lang['name'] ?? '') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <?php
                                if (!empty(CONFIG['_TMDBswitch'])) {
                                    TmdbHelper::input($torrent['tmdb'] ?? '');
                                }
                                ?>

                                <?php if (!empty(CONFIG['YOU_TUBE'])) : ?>
                                    <div class="form-group">
                                        <label for="edit_tube"><b><?= e(__('Video Tube')) ?></b></label>
                                        <input class="form-control" type="text" name="tube" id="edit_tube"
                                            value="<?= e($torrent['tube'] ?? '') ?>">
                                    </div>
                                <?php endif; ?>

                                <?php if (($currentUser->edit_torrents ?? '') === 'yes') : ?>
                                    <label>
                                        <input type="checkbox" name="banned" value="yes"
                                            <?= ($torrent['banned'] ?? '') === 'yes' ? 'checked' : '' ?>>
                                        <?= e(__('Banned')) ?>
                                    </label><br>

                                    <label>
                                        <input type="checkbox" name="sticky" value="yes"
                                            <?= ($torrent['sticky'] ?? '') === 'yes' ? 'checked' : '' ?>>
                                        Sticky
                                    </label><br>
                                <?php endif; ?>

                                <label>
                                    <input type="checkbox" name="visible" value="yes"
                                        <?= ($torrent['visible'] ?? '') === 'yes' ? 'checked' : '' ?>>
                                    <?= e(__('Visible')) ?>
                                </label><br>
                                <?= e(__('Visible On Main')) ?><br>

                                <?php if (
                                    ($torrent['external'] ?? '') !== 'yes'
                                    && ($currentUser->edit_torrents ?? '') === 'yes'
                                ) : ?>
                                    <label>
                                        <input type="checkbox" name="freeleech" value="1"
                                            <?= (int) ($torrent['freeleech'] ?? 0) === 1 ? 'checked' : '' ?>>
                                        <?= e(__('Free Leech')) ?>
                                    </label><br>

                                    <label>
                                        <input type="checkbox" name="vip" value="yes"
                                            <?= ($torrent['vip'] ?? '') === 'yes' ? 'checked' : '' ?>>
                                        VIP only
                                    </label><br>
                                <?php endif; ?>

                                <?php if (!empty(CONFIG['ANONYMOUSUPLOAD'])) : ?>
                                    <label>
                                        <input type="checkbox" name="anon" value="1"
                                            <?= ($torrent['anon'] ?? '') === 'yes' ? 'checked' : '' ?>>
                                        <?= e(__('Anonymous Upload')) ?>
                                    </label>
                                <?php endif; ?>

                                <!-- NFO keep / delete / update -->
                                <div class="form-group mt-3">
                                    <label><b><?= e(__('NFO')) ?></b></label><br>
                                    <label><input type="radio" name="nfoaction" value="keep" checked> <?= e(__('Keep')) ?></label>
                                    <label><input type="radio" name="nfoaction" value="delete"> <?= e(__('Delete')) ?></label>
                                    <label><input type="radio" name="nfoaction" value="update"> <?= e(__('Update')) ?></label>
                                    <input type="file" name="nfofile" class="form-control mt-1">
                                </div>

                                <!-- Image 1 keep / delete / update -->
                                <div class="form-group mt-3">
                                    <label><b><?= e(__('Image')) ?> 1</b></label><br>
                                    <label><input type="radio" name="img1action" value="keep" checked> <?= e(__('Keep')) ?></label>
                                    <label><input type="radio" name="img1action" value="delete"> <?= e(__('Delete')) ?></label>
                                    <label><input type="radio" name="img1action" value="update"> <?= e(__('Update')) ?></label>
                                    <input type="file" name="image0" class="form-control mt-1" accept="image/*">
                                </div>

                                <!-- Image 2 keep / delete / update -->
                                <div class="form-group mt-3">
                                    <label><b><?= e(__('Image')) ?> 2</b></label><br>
                                    <label><input type="radio" name="img2action" value="keep" checked> <?= e(__('Keep')) ?></label>
                                    <label><input type="radio" name="img2action" value="delete"> <?= e(__('Delete')) ?></label>
                                    <label><input type="radio" name="img2action" value="update"> <?= e(__('Update')) ?></label>
                                    <input type="file" name="image1" class="form-control mt-1" accept="image/*">
                                </div>
                            </div>
                        </div>

                        <!-- Description (BBCode) -->
                        <div class="mt-3">
                            <label><b><?= e(__('Description')) ?></b></label>
                            <?php textbbcode('bbform', 'descr', $torrent['descr'] ?? ''); ?>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="ttbtn"
                            onclick="document.getElementById('editModal').classList.remove('open')">
                            <?= e(__('Close')) ?>
                        </button>
                        <button type="submit" class="ttbtn"><?= e(__('Save')) ?></button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <!-- === /Edit modal === -->
<?php endif; ?>

<?php
theme_footer();