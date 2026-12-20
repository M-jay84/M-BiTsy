<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Invite tree for a user – lists confirmed accounts they invited.
 *
 * Route: /invite/tree/{id}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (empty(CONFIG['INVITEONLY']) && empty(CONFIG['ENABLEINVITES'])) {
    redirect('home', __('Invites Disabled Msg'), 'info');
}

$id = (int) router_param(0, 0);

if ($id < 1) {
    redirect('home', __('Missing ID'), 'info');
}

// ------------------------------------------------------------------
// Fetch confirmed invitees
// ------------------------------------------------------------------
$rows = DB::run(
    'SELECT * FROM users WHERE status = ? AND invited_by = ? ORDER BY username',
    ['confirmed', $id]
)->fetchAll(PDO::FETCH_ASSOC);

if ($rows === []) {
    redirect('profile/view/' . $id, __('User Not Invited'), 'info');
}

$title = __('Invites') . ' #' . $id;

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header($title);
block_begin($title);
render_flash();
?>

<!-- === Invite tree table === -->
<div class="table-responsive p-2">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(__('User')) ?></th>
                <th><?= e(__('Class')) ?></th>
                <th><?= e(__('Registered')) ?></th>
                <th><?= e(__('Last Access')) ?></th>
                <th><?= e(__('Downloaded')) ?></th>
                <th><?= e(__('Uploaded')) ?></th>
                <th><?= e(__('Ratio')) ?></th>
                <th><?= e(__('Warned')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $arr) :
            $downloaded = (float) ($arr['downloaded'] ?? 0);
            $uploaded   = (float) ($arr['uploaded'] ?? 0);
            $ratio      = $downloaded > 0
                ? number_format($uploaded / $downloaded, 1)
                : '---';

            $warned = (($arr['warned'] ?? '') === 'yes')
                ? '<span style="color:red"><b>' . e(__('Yes')) . '</b></span>'
                : '<span style="color:limegreen"><b>' . e(__('No')) . '</b></span>';

            $added = date('j F y', strtotime(user_timezone_date($arr['added'] ?? '')));
            $last  = date('j F y', strtotime(user_timezone_date($arr['last_access'] ?? '')));

            if (($arr['added'] ?? '') === '0000-00-00 00:00:00' || $added === '') {
                $added = '---';
            }
            if (($arr['last_access'] ?? '') === '0000-00-00 00:00:00' || $last === '') {
                $last = '---';
            }
            ?>
            <tr>
                <td><b><?= coloredname((int) ($arr['id'] ?? 0)) ?></b></td>
                <td><?= e(get_user_class_name($arr['class'] ?? 0)) ?></td>
                <td><?= e($added) ?></td>
                <td><?= e($last) ?></td>
                <td><?= mksize((int) $downloaded) ?></td>
                <td><?= mksize((int) $uploaded) ?></td>
                <td><?= get_ratio_color($ratio) ?></td>
                <td><?= $warned ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<!-- === /Invite tree table === -->

<?php
block_end();
theme_footer();