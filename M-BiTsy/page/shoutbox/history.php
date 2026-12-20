<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Full shoutbox history page (latest 60 messages).
 *
 * Route: /shoutbox/history
 */

use Backend\Libs\DB;

// ------------------------------------------------------------------
// Latest 60 shouts
// ------------------------------------------------------------------
$shouts = DB::run(
    "SELECT s.msgid, s.userid, s.date, s.user, s.message, u.avatar
     FROM shoutbox s
     LEFT JOIN users u ON u.id = s.userid
     ORDER BY s.msgid DESC
     LIMIT 60"
)->fetchAll(PDO::FETCH_ASSOC);

$defaultAv = url('storage/theme/default/images/misc/default_avatar.webp');

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('History'));
block_begin(__('History'));
render_flash();
?>

<!-- === Shout history === -->
<div class="shoutbox-wrapper border-box">
    <div class="shoutbox-messages" style="max-height: 600px;">
        <table class="shoutbox-table">
            <?php foreach ($shouts as $row) :
                $uid = (int) ($row['userid'] ?? 0);
                $av  = ($uid > 0 && !empty($row['avatar']))
                    ? (string) $row['avatar']
                    : $defaultAv;
                ?>
                <tr>
                    <td class="shout-time">
                        <i class="fa fa-clock-o"></i>
                        <?= e(date('j F y', strtotime(user_timezone_date($row['date'])))) ?>
                    </td>
                    <td class="shout-user">
                        <img src="<?= e($av) ?>" alt="" width="20" height="20">
                        <b><?= coloredname($uid) ?>:</b>
                    </td>
                    <td class="shout-msg">
                        <?= nl2br(format_comment($row['message'] ?? '')) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
<!-- === /Shout history === -->

<?php
block_end();
theme_footer();