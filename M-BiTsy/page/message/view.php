<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * View a private message thread.
 *
 * Route: /message/view/{id}
 *
 * Loads the full conversation via the history field,
 * marks incoming unread messages as read, and provides a reply modal.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$id = (int) router_param(0, 0);

if ($id < 1) {
    redirect('message/mailbox/inbox', __('Missing ID'), 'info');
}

$userid = (int) Auth::id();

// ------------------------------------------------------------------
// Load the message
// ------------------------------------------------------------------
$msg = DB::run(
    'SELECT * FROM messages WHERE id = ?',
    [$id]
)->fetch(PDO::FETCH_ASSOC);

if (!$msg) {
    redirect('message/mailbox/inbox', __('Missing ID'), 'info');
}

// Only sender or receiver may view the message
if ((int) $msg['sender'] !== $userid && (int) $msg['receiver'] !== $userid) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Conversation root (history) id + full thread
// ------------------------------------------------------------------
$historyId = (int) ($msg['history'] ?: $msg['id']);

$thread = DB::run(
    'SELECT * FROM messages
     WHERE (history = ? OR id = ?)
       AND (sender = ? OR receiver = ?)
     ORDER BY added ASC',
    [$historyId, $historyId, $userid, $userid]
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// Mark incoming unread messages in this thread as read
// ------------------------------------------------------------------
if (($msg['unread'] ?? '') === 'yes' && (int) $msg['receiver'] === $userid) {
    DB::run(
        'UPDATE messages
         SET unread = ?
         WHERE (history = ? OR id = ?)
           AND receiver = ?
           AND unread = ?',
        ['no', $historyId, $historyId, $userid, 'yes']
    );
}

// Who to reply to
$replyTo = ((int) $msg['receiver'] === $userid)
    ? (int) $msg['sender']
    : (int) $msg['receiver'];

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Message'));
block_begin(__('Message'));
render_flash();
?>

<!-- === Mailbox navigation === -->
<p class="text-center mb-3">
    <a href="<?= e(url('message/mailbox/inbox')) ?>" class="ttbtn"><?= e(__('Inbox')) ?></a>
    <a href="<?= e(url('message/mailbox/outbox')) ?>" class="ttbtn"><?= e(__('Outbox')) ?></a>
    <a href="<?= e(url('message/create')) ?>" class="ttbtn"><?= e(__('Compose')) ?></a>
</p>
<!-- === /Mailbox navigation === -->

<!-- === Subject header === -->
<div class="tt_block mb-3">
    <div class="tt_blockhead">
        <?= e($msg['subject'] ?: __('(no subject)')) ?>
    </div>
</div>
<!-- === /Subject header === -->

<!-- === Conversation thread === -->
<div class="conversation border-box mb-4">
    <?php foreach ($thread as $m) :
        $isMe = (int) $m['sender'] === $userid;
        ?>
        <div class="message-bubble <?= $isMe ? 'message-me' : 'message-other' ?>">
            <div class="message-meta">
                <?= coloredname((int) $m['sender']) ?>
                <span class="message-date">
                    <?= e(date('j F y', strtotime(user_timezone_date($m['added'] ?? '')))) ?>
                </span>
            </div>
            <div class="message-body">
                <?= format_comment($m['msg'] ?? '') ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<!-- === /Conversation thread === -->

<!-- === Reply button === -->
<div class="text-center mb-4">
    <a href="#" class="ttbtn"
       onclick="document.getElementById('replyModal').classList.add('open'); return false;">
        <?= e(__('Reply')) ?>
    </a>
</div>
<!-- === /Reply button === -->

<!-- === Reply modal === -->
<form method="post" action="<?= e(url('message/submit')) ?>">

    <div class="modal" id="replyModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    
                    <?= csrf_field() ?>
                    <input type="hidden" name="receiver" value="<?= $replyTo ?>">
                    <input type="hidden" name="subject" value="<?= e($msg['subject'] ?? '') ?>">
                    <input type="hidden" name="history" value="<?= $historyId ?>">
                    <input type="hidden" name="Update" value="create">

                    <div class="text-center mb-3">
                        <h5><?= e(__('Reply')) ?> to <?= coloredname($replyTo) ?></h5>
                        <div class="small text-muted"><?= e($msg['subject'] ?? '') ?></div>
                    </div>

                    <?php textbbcode('form', 'body'); ?>

                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox"
                               name="save" value="1" id="saveCopy" checked>
                        <label class="form-check-label" for="saveCopy">
                            <?= e(__('Save Copy')) ?>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('replyModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Send')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Reply modal === -->

<?php
block_end();
theme_footer();