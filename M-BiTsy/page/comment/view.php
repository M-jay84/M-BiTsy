<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Display comments for a torrent, news item, or user profile.
 *
 * Route: /comment/view/{id}/{type}
 * Allowed types: torrent | news | id (user)
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\TableHelper;

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Route params
// ------------------------------------------------------------------
$id   = (int) router_param(0, 0);
$type = (string) router_param(1, 'torrent');

if ($id < 1) {
    redirect('home', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Resolve parent item and which comments column to use
// ------------------------------------------------------------------
$row   = null;
$title = '';
$col   = 'comments.torrent'; // default column

if ($type === 'news') {
    $row = DB::run(
        'SELECT * FROM news WHERE id = ?',
        [$id]
    )->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        redirect('comment/view/' . $id . '/news', __('Missing ID'), 'info');
    }

    $title = __('News');
    $col   = 'comments.news';
} elseif ($type === 'torrent') {
    $row = DB::run(
        'SELECT id, name FROM torrents WHERE id = ?',
        [$id]
    )->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        redirect('home', __('Torrent Not Found'), 'info');
    }

    $title = __('Comment For') . ' ' . ($row['name'] ?? '');
    $col   = 'comments.torrent';
} elseif ($type === 'req') {
    $row = DB::run(
        'SELECT request FROM requests WHERE id = ?',
        [$id]
    )->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        redirect('home', __('Request Not Found'), 'info');
    }

    $title = __('Comment For') . ' ' . ($row['request'] ?? '');
    $col   = 'comments.req';
} elseif ($type === 'id') {
    // Comments left on a user profile
    $title = __('Comment For') . ' ' . strip_tags(coloredname($id));
    $col   = 'comments.user';
}

// ------------------------------------------------------------------
// Count + fetch comments
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(id) FROM comments WHERE $col = ?",
    [$id]
)->fetchColumn();

$pager    = '';
$comments = [];

if ($count > 0) {
    [$pager, $limit] = pagination(
        10,
        $count,
        URLROOT . "/comment/view/{$id}/{$type}?"
    );

    $comments = DB::run(
        "SELECT comments.id, text, user, comments.added, avatar, signature,
                username, title, class, uploaded, downloaded, privacy, donated
         FROM comments
         LEFT JOIN users ON comments.user = users.id
         WHERE $col = ?
         ORDER BY comments.id DESC
         $limit",
        [$id]
    )->fetchAll(PDO::FETCH_ASSOC);
}

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
$pageTitle = is_string($title) ? strip_tags($title) : __('Comments');

theme_header($pageTitle);
block_begin($pageTitle);
render_flash();

if ($type !== 'id') :
?>
    <!-- === Add comment button === -->
    <p class="text-center">
        <a href="#" class="ttbtn"
           onclick="document.getElementById('addModal').classList.add('open'); return false;">
            <?= e(__('Add')) ?>
        </a>
    </p><br>
    <!-- === /Add comment button === -->
<?php
endif;

if ($type === 'news' && $row) :
?>
    <!-- === News item preview === -->
    <div class="border-box">
        <div class="text-center">
            <b><?= e($row['title'] ?? '') ?></b><br>
            <?= format_comment($row['body'] ?? '') ?><br>
        </div>
    </div>
    <br>
    <!-- === /News item preview === -->
<?php
endif;

if ($count > 0) {
    TableHelper::CommentTable($comments, $id, $type);
} else {
    echo '<br><div class="text-center"><b>' . e(__('No Comments')) . '</b></div><br>';
}

echo $pager;
?>

<!-- === Add / edit comment modal === -->
<form id="submit" method="post" action="<?= e(url("comment/submit/{$id}/{$type}")) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="addModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <?php textbbcode('submit', 'text'); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('addModal').classList.remove('open');">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Save')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Add / edit comment modal === -->

<?php
block_end();
theme_footer();