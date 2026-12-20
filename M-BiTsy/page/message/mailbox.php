<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Inbox / outbox listing.
 *
 * Route: /message/mailbox/{inbox|outbox}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access check
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Resolve mailbox type (inbox or outbox)
// ------------------------------------------------------------------
$type = (string) router_param(0, 'inbox');

if (!in_array($type, ['inbox', 'outbox'], true)) {
    $type = 'inbox';
}

$userid = (int) Auth::id();

if ($type === 'outbox') {
    $where   = "sender = ? AND location IN ('out','both')";
    $pageUrl = url('message/mailbox/outbox?');
} else {
    $type    = 'inbox';
    $where   = "receiver = ? AND location IN ('in','both')";
    $pageUrl = url('message/mailbox/inbox?');
}

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(*) FROM messages WHERE $where",
    [$userid]
)->fetchColumn();

[$pager, $limit] = pagination(25, $count, $pageUrl);

// ------------------------------------------------------------------
// Fetch messages
// ------------------------------------------------------------------
$messages = DB::run(
    "SELECT * FROM messages WHERE $where ORDER BY added DESC $limit",
    [$userid]
)->fetchAll(PDO::FETCH_ASSOC);

$caption = $type === 'outbox' ? __('Outbox') : __('Inbox');

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header($caption);
block_begin($caption);
render_flash();
?>

<form method="post" action="<?= e(url('message/delete/' . $type)) ?>">
    <?= csrf_field() ?>

    <!-- === Mailbox navigation === -->
    <p class="text-center mb-3">
        <a href="<?= e(url('message/mailbox/inbox')) ?>"
           class="ttbtn <?= $type === 'inbox' ? 'active' : '' ?>">
            <?= e(__('Inbox')) ?>
        </a>
        <a href="<?= e(url('message/mailbox/outbox')) ?>"
           class="ttbtn <?= $type === 'outbox' ? 'active' : '' ?>">
            <?= e(__('Outbox')) ?>
        </a>
        <a href="<?= e(url('message/create')) ?>" class="ttbtn">
            <?= e(__('Compose')) ?>
        </a>
    </p>
    <!-- === /Mailbox navigation === -->

    <!-- === Message list === -->
    <div class="table-responsive rounded">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th style="width:40px">
                        <input type="checkbox" onclick="
                            document.querySelectorAll('input[name=\'del[]\']')
                                .forEach(function (cb) { cb.checked = this.checked; }.bind(this));
                        ">
                    </th>
                    <th style="width:50px"><?= e(__('Read')) ?></th>
                    <th><?= e(__('Subject')) ?></th>
                    <th><?= $type === 'inbox' ? e(__('From')) : e(__('To')) ?></th>
                    <th style="width:160px"><?= e(__('Date')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if ($messages === []) : ?>
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">
                        <?= e(__('No Messages')) ?>
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($messages as $msg) :
                    $isUnread = ($msg['unread'] ?? '') === 'yes' && $type === 'inbox';
                    $otherId  = $type === 'inbox'
                        ? (int) $msg['sender']
                        : (int) $msg['receiver'];
                    ?>
                    <tr class="<?= $isUnread ? 'table-warning' : '' ?>">
                        <td>
                            <input type="checkbox" name="del[]" value="<?= (int) $msg['id'] ?>">
                        </td>
                        <td>
                            <?php if ($isUnread) : ?>
                                <i class="fa fa-file-text tticon-red" title="<?= e(__('Unread')) ?>"></i>
                            <?php else : ?>
                                <i class="fa fa-file-text" title="<?= e(__('Read')) ?>"></i>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= e(url('message/view/' . (int) $msg['id'])) ?>">
                                <b><?= e($msg['subject'] ?: '(no subject)') ?></b>
                            </a>
                        </td>
                        <td><?= coloredname($otherId) ?></td>
                        <td class="small text-muted">
                            <?= e(date('j F y', strtotime(user_timezone_date($msg['added'] ?? '')))) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <!-- === /Message list === -->

    <!-- === Bulk actions === -->
    <div class="d-flex justify-content-between align-items-center p-2">
        <div class="small">
            <i class="fa fa-file-text tticon-red"></i> <?= e(__('Unread')) ?> &nbsp;
            <i class="fa fa-file-text"></i> <?= e(__('Read')) ?>
        </div>
        <div>
            <button type="submit" name="delete" value="1" class="ttbtn">
                <?= e(__('Delete')) ?>
            </button>
            <?php if ($type === 'inbox') : ?>
                <button type="submit" name="read" value="1" class="ttbtn">
                    <?= e(__('Mark Read')) ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
    <!-- === /Bulk actions === -->
</form>

<?= $pager ?>

<?php
block_end();
theme_footer();