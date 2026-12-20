<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Friend / enemy list for a user.
 *
 * Route: /friend/view/{userId?}/{friend|enemy}
 *
 * - Defaults to the current user’s list when no ID is given.
 * - Only the owner or staff may view a list.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$currentUser = Auth::user();

if (($currentUser->view_users ?? '') !== 'yes' && !Auth::isStaff()) {
    redirect('home', __('No User View'), 'info');
}

$id   = (int) router_param(0, 0);
$type = strtolower((string) router_param(1, 'friend'));

if ($id < 1) {
    $id = (int) Auth::id();
}

if (!in_array($type, ['friend', 'enemy'], true)) {
    $type = 'friend';
}

// Only owner or staff can view a list
if (!Auth::isStaff() && $id !== (int) Auth::id()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Fetch friend/enemy rows
// ------------------------------------------------------------------
$rows = DB::run(
    "SELECT f.friendid AS id, u.username, u.class, u.avatar, u.title, u.enabled, u.last_access
     FROM friends AS f
     INNER JOIN users AS u ON u.id = f.friendid
     WHERE f.userid = ? AND f.friend = ?
     ORDER BY u.username ASC",
    [$id, $type]
)->fetchAll(PDO::FETCH_ASSOC);

$label = $type === 'enemy' ? __('Enemy') : __('Friend');

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header($label);
block_begin($label . ' — ' . coloredname($id));
render_flash();
?>

<!-- === Friend / Enemy tabs === -->
<p class="text-center">
    <a href="<?= e(url('friend/view/' . $id . '/friend')) ?>"><?= e(__('Friend')) ?></a>
    |
    <a href="<?= e(url('friend/view/' . $id . '/enemy')) ?>"><?= e(__('Enemy')) ?></a>
</p>
<!-- === /Friend / Enemy tabs === -->

<!-- === Friend / Enemy list === -->
<?php if ($rows === []) : ?>
    <p class="text-center text-muted">—</p>
<?php else : ?>
    <div class="friend-list">
    <?php foreach ($rows as $row) :
        $fid    = (int) $row['id'];
        $avatar = (string) ($row['avatar'] ?? '');

        if ($avatar === '') {
            $avatar = url('storage/theme/default/images/misc/default_avatar.webp');
        }
        ?>
        <div class="friend-card">
            <img src="<?= e($avatar) ?>" width="64" height="64" alt="" class="rounded">
            <div>
                <div><b><?= coloredname($fid) ?></b></div>
                <div class="small">
                    <?= e(__('Last Seen')) ?>:
                    <?= e(date('j F y', strtotime(user_timezone_date($row['last_access'] ?? '')))) ?>
                </div>
                <div class="friend-actions">
                    <a href="<?= e(url('message/create/' . $fid)) ?>" title="PM">
                        <i class="fa fa-comment"></i>
                    </a>
                    <a href="<?= e(url('profile/view/' . $fid)) ?>" title="<?= e(__('Profile')) ?>">
                        <i class="fa fa-user"></i>
                    </a>
                    <?php if ($id === (int) Auth::id()) : ?>
                        <a href="<?= e(url('friend/submit/' . $fid . '/' . $type . '/1')) ?>"
                           title="<?= e(__('Delete')) ?>">
                            <i class="fa fa-trash tticon-red"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<!-- === /Friend / Enemy list === -->

<?php
block_end();
theme_footer();