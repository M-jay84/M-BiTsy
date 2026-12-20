<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Compact admin dashboard strip (cleanup, pending users, staff mail, MySQL).
 */

use Backend\Libs\DB;

// ------------------------------------------------------------------
// Last cleanup run
// ------------------------------------------------------------------
$lastTs = DB::run(
    'SELECT last_time FROM tasks WHERE task = ? LIMIT 1',
    ['cleanup']
)->fetchColumn();

$lastclean = $lastTs
    ? get_elapsed_time((int) $lastTs)
    : __('Never');

// ------------------------------------------------------------------
// MySQL version
// ------------------------------------------------------------------
$mysqlver = (string) DB::run('SELECT VERSION()')->fetchColumn();

// ------------------------------------------------------------------
// Pending registrations (non-invite)
// ------------------------------------------------------------------
$pending = (int) DB::run(
    'SELECT COUNT(id) FROM users WHERE status = ? AND invited_by = ?',
    ['pending', 0]
)->fetchColumn();

// ------------------------------------------------------------------
// Unanswered staff contact messages
// ------------------------------------------------------------------
$messages = (int) DB::run(
    'SELECT COUNT(id) FROM staffmessages WHERE answer IS NULL'
)->fetchColumn();
?>
<!-- === Admin dashboard strip === -->
<div class="text-center">
    <?= e(__('Last Cleanup Performed')) ?>:
    <?= e((string) $lastclean) ?>
    [<a href="<?= e(url('task/cleanup')) ?>"><b><?= e(__('Force Clean')) ?></b></a>]<br>

    <b><?= e(__('Users Awaiting Validation')) ?>:</b>
    <a href="<?= e(url('confirmreg/view')) ?>"><b>(<?= (int) $pending ?>)</b></a><br>

    <b><?= e(__('Staff Contact')) ?>:</b>
    <a href="<?= e(url('contact/admin')) ?>"><b>(<?= (int) $messages ?>)</b></a><br>

    &nbsp;-&nbsp;<b><?= e($mysqlver) ?></b><br>

    <a href="<?= e(url('task/cache')) ?>"><b><?= e(__('Purge Cache')) ?></b></a>
</div><br>
<!-- === /Admin dashboard strip === -->