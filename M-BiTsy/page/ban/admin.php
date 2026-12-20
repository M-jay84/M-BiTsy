<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Staff ban management page.
 *
 * Lists bans with optional type filter and search.
 * Provides add / edit modals and bulk delete.
 *
 * Route: /ban/admin/{type?}
 * Allowed types: all | ip | username | email | domain
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Filter parameters
// ------------------------------------------------------------------
$type = (string) router_param(0, 'all');

$allowedTypes = ['all', 'ip', 'username', 'email', 'domain'];

if (!in_array($type, $allowedTypes, true)) {
    $type = 'all';
}

$search = trim((string) ($_GET['q'] ?? ''));

// ------------------------------------------------------------------
// Build WHERE clause
// ------------------------------------------------------------------
$where  = [];
$params = [];

if ($type !== 'all') {
    $where[]  = 'bans.type = ?';
    $params[] = $type;
}

if ($search !== '') {
    $where[] = '(bans.first LIKE ? OR bans.last LIKE ? OR bans.comment LIKE ?)';
    $term    = '%' . $search . '%';
    array_push($params, $term, $term, $term);
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

// ------------------------------------------------------------------
// Pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(*) FROM bans $whereSql",
    $params
)->fetchColumn();

$perPage = 40;

[$pager, $limit] = pagination(
    $perPage,
    $count,
    URLROOT . '/ban/admin/' . $type . '?'
);

// ------------------------------------------------------------------
// Fetch bans
// ------------------------------------------------------------------
$bans = DB::run(
    "SELECT bans.id, bans.added, bans.addedby,
            bans.first, bans.last, bans.comment, bans.type
     FROM bans
     $whereSql
     ORDER BY bans.added DESC, bans.id DESC
     $limit",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Banned'));
block_begin(__('Banned'));
theme_admin_panel();
render_flash();
?>

<!-- === Add button === -->
<p class="text-center">
    <a href="#"
       class="ttbtn"
       onclick="document.getElementById('banModal').classList.add('open'); return false;">
        <?= e(__('Add')) ?>
    </a>
</p><br>
<!-- === /Add button === -->

<!-- === Type filter tabs === -->
<div class="border-box text-center">
    <a href="<?= e(url('ban/admin/all')) ?>"><?= e(__('All')) ?></a>&nbsp;
    <a href="<?= e(url('ban/admin/ip')) ?>"><?= e(__('IP')) ?></a>&nbsp;
    <a href="<?= e(url('ban/admin/username')) ?>"><?= e(__('Username')) ?></a>&nbsp;
    <a href="<?= e(url('ban/admin/email')) ?>"><?= e(__('Email')) ?></a>&nbsp;
    <a href="<?= e(url('ban/admin/domain')) ?>"><?= e(__('Domain')) ?></a>
</div>
<!-- === /Type filter tabs === -->

<!-- === Search form === -->
<form method="get" action="<?= e(url('ban/admin/' . $type)) ?>">
    <div class="form-group text-center">
        <input
            type="text"
            name="q"
            class="form-control"
            value="<?= e($search) ?>"
            placeholder="<?= e(__('Search')) ?>"
        >
    </div>
    <p class="text-center">
        <button type="submit" class="ttbtn"><?= e(__('Search')) ?></button>
        <a href="<?= e(url('ban/admin/' . $type)) ?>" class="ttbtn">
            <?= e(__('Reset')) ?>
        </a>
    </p>
</form><br>
<!-- === /Search form === -->

<!-- === Bans table + bulk delete === -->
<form id="delete" action="<?= e(url('ban/delete')) ?>" method="post">
    <?= csrf_field() ?>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Date Added')) ?></th>
                    <th><?= e(__('Type')) ?></th>
                    <th><?= e(__('First')) ?></th>
                    <th><?= e(__('Last')) ?></th>
                    <th><?= e(__('Added By')) ?></th>
                    <th><?= e(__('Comment')) ?></th>
                    <th><?= e(__('Edit')) ?></th>
                    <th>
                        <input
                            type="checkbox"
                            name="checkall"
                            onclick="checkAll(this.form.id);"
                        >
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php if ($bans === []) : ?>
                <tr>
                    <td colspan="8" class="text-center">
                        <?= e(__('No Records')) ?>
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($bans as $row) : ?>
                    <tr>
                        <td><?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?></td>
                        <td><?= e(ucfirst((string) $row['type'])) ?></td>
                        <td><?= e($row['first'] ?? '') ?></td>
                        <td><?= e($row['last'] ?? '') ?></td>
                        <td><?= coloredname((int) ($row['addedby'] ?? 0)) ?></td>
                        <td><?= e($row['comment'] ?? '') ?></td>
                        <td>
                            <a
                                href="#"
                                onclick="document.getElementById('editModal<?= (int) $row['id'] ?>').classList.add('open'); return false;"
                            >
                                <?= e(__('Edit')) ?>
                            </a>
                        </td>
                        <td>
                            <input
                                type="checkbox"
                                name="ids[]"
                                value="<?= (int) $row['id'] ?>"
                            >
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <p class="text-center">
        <button type="submit" class="ttbtn">
            <?= e(__('Delete')) ?>
        </button>
    </p>
</form>
<!-- === /Bans table + bulk delete === -->

<?= $pager ?>

<!-- === Add ban modal === -->
<form method="post" action="<?= e(url('ban/add')) ?>">
    <?= csrf_field() ?>

    <div class="modal" id="banModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">

                    <div class="text-center">
                        <b><?= e(__('Add Ban')) ?></b>
                    </div>

                    <div class="form-group">
                        <select name="type" class="form-control" required>
                            <option value="ip"><?= e(__('IP')) ?></option>
                            <option value="username"><?= e(__('Username')) ?></option>
                            <option value="email"><?= e(__('Email')) ?></option>
                            <option value="domain"><?= e(__('Domain')) ?></option>
                        </select>
                    </div>

                    <div class="form-group">
                        <textarea
                            name="first"
                            class="form-control fullwidth"
                            rows="5"
                            placeholder="<?= e(__('Ban Email IP')) ?> <?= e(__('(one entry per line)')) ?>"
                            required
                        ></textarea>
                    </div>

                    <div class="form-group">
                        <input
                            type="text"
                            name="last"
                            class="form-control fullwidth"
                            placeholder="<?= e(__('Last')) ?> <?= e(__('(optional IP range end)')) ?>"
                        >
                    </div>

                    <div class="form-group">
                        <input
                            type="text"
                            name="comment"
                            class="form-control fullwidth"
                            maxlength="200"
                            placeholder="<?= e(__('Comment')) ?>"
                            required
                        >
                    </div>

                    <p class="text-muted">
                       <?= e(__('IP range: use CIDR or start/end addresses.')) ?>
                    </p>

                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="ttbtn"
                        onclick="document.getElementById('banModal').classList.remove('open');"
                    >
                        <?= e(__('Close')) ?>
                    </button>

                    <button type="submit" class="ttbtn">
                        <?= e(__('Submit')) ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Add ban modal === -->

<!-- === Edit ban modals (one per row) === -->
<?php foreach ($bans as $row) : ?>
    <form method="post" action="<?= e(url('ban/edit')) ?>">
        <?= csrf_field() ?>

        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">

        <div class="modal" id="editModal<?= (int) $row['id'] ?>">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-body">

                        <div class="text-center">
                            <b><?= e(__('Edit Ban')) ?></b>
                        </div>

                        <div class="form-group">
                            <select name="type" class="form-control" required>
                                <?php foreach (['ip', 'username', 'email', 'domain'] as $banType) : ?>
                                    <option
                                        value="<?= e($banType) ?>"
                                        <?= ($row['type'] ?? '') === $banType ? 'selected' : '' ?>
                                    >
                                        <?= e(ucfirst($banType)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <input
                                type="text"
                                name="first"
                                class="form-control fullwidth"
                                value="<?= e($row['first'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <input
                                type="text"
                                name="last"
                                class="form-control fullwidth"
                                value="<?= e($row['last'] ?? '') ?>"
                                placeholder="<?= e(__('Last')) ?>"
                            >
                        </div>

                        <div class="form-group">
                            <input
                                type="text"
                                name="comment"
                                class="form-control fullwidth"
                                maxlength="200"
                                value="<?= e($row['comment'] ?? '') ?>"
                                required
                            >
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button
                            type="button"
                            class="ttbtn"
                            onclick="document.getElementById('editModal<?= (int) $row['id'] ?>').classList.remove('open');"
                        >
                            <?= e(__('Close')) ?>
                        </button>

                        <button type="submit" class="ttbtn">
                            <?= e(__('Save')) ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
<?php endforeach; ?>
<!-- === /Edit ban modals === -->

<?php
block_end();
theme_admin_footer();