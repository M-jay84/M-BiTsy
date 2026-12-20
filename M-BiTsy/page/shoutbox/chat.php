<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Shoutbox message list (embedded widget).
 *
 * Shows the latest 20 shouts. Authors can edit their own within 24h;
 * staff can edit/delete any.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();
$isLoggedIn  = Auth::check();
$canMod      = $isLoggedIn && (
    ($currentUser->edit_users ?? '') === 'yes' || Auth::isStaff()
);

// ------------------------------------------------------------------
// Latest 20 shouts
// ------------------------------------------------------------------
$shouts = DB::run(
    "SELECT s.msgid, s.userid, s.date, s.user, s.message, u.avatar
     FROM shoutbox s
     LEFT JOIN users u ON u.id = s.userid
     ORDER BY s.msgid DESC
     LIMIT 20"
)->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- === Shoutbox messages === -->
<div class="shoutbox-wrapper border-box">
    <div class="shoutbox-messages">
        <table class="shoutbox-table">
            <?php foreach ($shouts as $row) :
                $uid     = (int) ($row['userid'] ?? 0);
                $av      = ($uid > 0 && !empty($row['avatar']))
                    ? data_uri(AVATAR_PATH . '/' . $row['avatar'])
                    : url('storage/theme/default/images/misc/default_avatar.webp');
                $message = $row['message'] ?? '';

                // Staff can always edit; authors can edit own messages for 24h
                $canEdit = $canMod;

                if (
                    !$canEdit
                    && $isLoggedIn
                    && (string) $currentUser->username === (string) ($row['user'] ?? '')
                ) {
                    $canEdit = strtotime($row['date'] ?? '') > (time() - 86400);
                }
                ?>
                <tr>
                    <td class="shout-time">
                        <i class="fa fa-clock-o"></i>
                        <?= e(date('j M H.i', strtotime(user_timezone_date($row['date'])))) ?>
                    </td>
                    <td class="shout-user">
                        <img src="<?= e($av) ?>" alt="" width="20" height="20">
                        <b><?= coloredname($uid) ?>:</b>
                    </td>
                    <td class="shout-msg">
                        <?= nl2br(format_comment($message)) ?>

                        <?php if ($canMod) : ?>
                            <a href="<?= e(url('shoutbox/delete/' . (int) $row['msgid'])) ?>"
                               onclick="return confirm('<?= e(__('Are You Sure')) ?>')"
                               title="<?= e(__('Delete')) ?>">
                                <i class="fa fa-trash"></i>
                            </a>
                        <?php endif; ?>

                        <?php if ($canEdit) : ?>
                            <a href="javascript:;"
                               class="shout-edit"
                               data-id="<?= (int) $row['msgid'] ?>"
                               data-text="<?= e($message) ?>"
                               data-user="<?= $uid ?>"
                               title="<?= e(__('Edit')) ?>">
                                <i class="fa fa-pencil"></i>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
<!-- === /Shoutbox messages === -->

<?php if ($isLoggedIn) : ?>
    <!-- === Edit shout modal === -->
    <form method="post" action="<?= e(url('shoutbox/edit')) ?>">
        <?= csrf_field() ?>
        <div class="modal" id="editModal">
            <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="hidden" name="id" id="shout_id">
                    <input type="hidden" name="user" id="shout_user">
                    <input type="text" name="text" id="shout_text" class="fullwidth" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('editModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                </div>
            </div>
            </div>
        </div>
    </form>
    <!-- === /Edit shout modal === -->

    <script>
    // Wire up edit icons to open the modal with the correct data
    document.querySelectorAll('.shout-edit').forEach(function (el) {
        el.addEventListener('click', function () {
            document.getElementById('shout_id').value = this.dataset.id || '';
            document.getElementById('shout_text').value = this.dataset.text || '';
            document.getElementById('shout_user').value = this.dataset.user || '';
            document.getElementById('editModal').classList.add('open');
        });
    });
    </script>
<?php endif; ?>