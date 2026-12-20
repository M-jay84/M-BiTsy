<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff inbox for contact-staff messages.
 *
 * - List messages
 * - Reply (sends PM when sender is a registered user)
 * - Bulk delete
 *
 * Route: /contact/admin
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;
use Backend\Libs\Helpers\MessagesHelper;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Handle reply POST
// ------------------------------------------------------------------
if (is_post()) {
    csrf_verify() || redirect('contact/admin', __('Invalid Request'), 'info');

    $id       = input_int('id', 0);
    $response = trim(input_string('response'));
    $sender   = input_int('sender', 0);

    if ($id < 1 || $response === '') {
        redirect('contact/admin', __('Missing Form Data'), 'info');
    }

    // Notify registered sender via private message
    if ($sender > 0) {
        MessagesHelper::newinsert([
            'sender'   => (int) Auth::id(),
            'receiver' => $sender,
            'added'    => date('Y-m-d H:i:s'),
            'subject'  => __('Reply to staff message'),
            'msg'      => $response,
            'unread'   => 'yes',
            'location' => 'in',
        ]);
    }

    // Mark message as answered and store the reply text
    DB::run(
        'UPDATE staffmessages
         SET answered = 1, answeredby = ?, answer = ?
         WHERE id = ?',
        [(int) Auth::id(), $response, $id]
    );

    redirect('contact/admin', __('Update Complete'), 'success');
}

// ------------------------------------------------------------------
// List messages
// ------------------------------------------------------------------
$messages = DB::run(
    'SELECT * FROM staffmessages ORDER BY id DESC LIMIT 200'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Staff PMs'));
block_begin(__('Staff PMs'));
theme_admin_panel();
render_flash();
?>

<!-- === Message list + bulk delete form === -->
<form id="delete" method="post" action="<?= e(url('contact/delete')) ?>">
    <?= csrf_field() ?>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Subject')) ?></th>
                    <th><?= e(__('Sender')) ?></th>
                    <th><?= e(__('Added')) ?></th>
                    <th><?= e(__('Answered')) ?></th>
                    <th>
                        <input type="checkbox" onclick="checkAll(this.form.id)">
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($messages as $row) :
                $mid = (int) $row['id'];
                ?>
                <tr>
                    <td>
                        <a href="#"
                           class="contact-open"
                           data-id="<?= $mid ?>"
                           data-sender="<?= (int) $row['sender'] ?>"
                           data-subject="<?= e($row['subject'] ?? '') ?>"
                           data-msg="<?= e($row['msg'] ?? '') ?>">
                            <b><?= e($row['subject'] ?? '') ?></b>
                        </a>
                    </td>
                    <td>
                        <?= (int) $row['sender'] > 0
                            ? coloredname((int) $row['sender'])
                            : e(__('Guest')) ?>
                    </td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?></td>
                    <td>
                        <?php if ((int) $row['answered'] === 1) : ?>
                            <span class="text-success">
                                <?= e(__('Yes')) ?> — <?= coloredname((int) $row['answeredby']) ?>
                            </span>
                            <?php if (!empty($row['answer'])) : ?>
                                <a href="#"
                                   class="answer-open"
                                   data-answer="<?= e($row['answer']) ?>">
                                    <?= e(__('Answer')) ?>
                                </a>
                            <?php endif; ?>
                        <?php else : ?>
                            <span class="text-danger"><?= e(__('No')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <input type="checkbox" name="ids[]" value="<?= $mid ?>">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Delete')) ?></button>
    </p>
</form>
<!-- === /Message list + bulk delete form === -->

<!-- === Reply modal === -->
<form method="post" action="<?= e(url('contact/admin')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="contactModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="hidden" name="id" id="c_id">
                    <input type="hidden" name="sender" id="c_sender">
                    <input type="text" name="subject" id="c_subject" class="form-control" readonly>
                    <textarea id="c_msg" class="form-control" rows="6" readonly></textarea>
                    <textarea
                        name="response"
                        class="form-control"
                        rows="6"
                        placeholder="<?= e(__('Answer')) ?>"
                        required
                    ></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('contactModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Save')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Reply modal === -->

<!-- === View previous answer modal === -->
<div class="modal" id="answerModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-body">
                <textarea id="a_answer" class="form-control" rows="8" readonly></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="ttbtn"
                        onclick="document.getElementById('answerModal').classList.remove('open')">
                    <?= e(__('Close')) ?>
                </button>
            </div>
        </div>
    </div>
</div>
<!-- === /View previous answer modal === -->

<script>
// Open reply modal with message data
document.querySelectorAll('.contact-open').forEach(function (el) {
    el.addEventListener('click', function (e) {
        e.preventDefault();
        document.getElementById('c_id').value      = this.dataset.id      || '';
        document.getElementById('c_sender').value  = this.dataset.sender  || '';
        document.getElementById('c_subject').value = this.dataset.subject || '';
        document.getElementById('c_msg').value     = this.dataset.msg     || '';
        document.getElementById('contactModal').classList.add('open');
    });
});

// Open previous-answer modal
document.querySelectorAll('.answer-open').forEach(function (el) {
    el.addEventListener('click', function (e) {
        e.preventDefault();
        document.getElementById('a_answer').value = this.dataset.answer || '';
        document.getElementById('answerModal').classList.add('open');
    });
});
</script>

<?php
block_end();
theme_admin_footer();