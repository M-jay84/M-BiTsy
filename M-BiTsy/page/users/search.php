<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Advanced staff user search with bulk actions.
 *
 * Filters: name, email, IP, class, status, enabled, warned,
 * ratio, uploaded, downloaded.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// Accept both GET and POST so the form can stay on the same page.
$name       = trim((string) (post('name') ?: get('name', '')));
$email      = trim((string) (post('email') ?: get('email', '')));
$ip         = trim((string) (post('ip') ?: get('ip', '')));
$class      = trim((string) (post('class') ?: get('class', '')));
$status     = trim((string) (post('member') ?: get('member', '')));
$enabled    = trim((string) (post('account') ?: get('account', '')));
$warned     = trim((string) (post('warned') ?: get('warned', '')));
$ratio      = trim((string) (post('ratio') ?: get('ratio', '')));
$uploaded   = trim((string) (post('uploaded') ?: get('uploaded', '')));
$downloaded = trim((string) (post('downloaded') ?: get('downloaded', '')));

$where  = [];
$params = [];

if ($name !== '') {
    $where[]  = 'username LIKE ?';
    $params[] = '%' . $name . '%';
}

if ($email !== '') {
    $where[]  = 'email LIKE ?';
    $params[] = '%' . $email . '%';
}

if ($ip !== '') {
    $where[]  = 'ip LIKE ?';
    $params[] = '%' . $ip . '%';
}

if ($class !== '' && ctype_digit($class)) {
    $where[]  = 'class = ?';
    $params[] = (int) $class;
}

if (in_array($status, ['confirmed', 'pending'], true)) {
    $where[]  = 'status = ?';
    $params[] = $status;
}

if (in_array($enabled, ['yes', 'no'], true)) {
    $where[]  = 'enabled = ?';
    $params[] = $enabled;
}

if (in_array($warned, ['yes', 'no'], true)) {
    $where[]  = 'warned = ?';
    $params[] = $warned;
}

if ($ratio !== '' && is_numeric($ratio)) {
    $where[]  = 'downloaded > 0 AND uploaded / downloaded > ?';
    $params[] = (float) $ratio;
}

if ($uploaded !== '') {
    $where[]  = 'uploaded > ?';
    $params[] = (int) strtobytes($uploaded);
}

if ($downloaded !== '') {
    $where[]  = 'downloaded > ?';
    $params[] = (int) strtobytes($downloaded);
}

$sqlWhere = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$count = (int) DB::run(
    "SELECT COUNT(*) FROM users $sqlWhere",
    $params
)->fetchColumn();

[$pager, $limit] = pagination(25, $count, URLROOT . '/users/search?');

$rows = DB::run(
    "SELECT id, username, email, ip, added, last_access, status, enabled,
            warned, uploaded, downloaded, class
     FROM users
     $sqlWhere
     ORDER BY username ASC
     $limit",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

$groups = DB::run(
    'SELECT group_id, level FROM `groups` ORDER BY group_id ASC'
)->fetchAll(PDO::FETCH_ASSOC);

theme_admin_header(__('User Search'));
block_begin(__('User Search'));
theme_admin_panel();
render_flash();
?>

<!-- === Search filters form === -->
<form method="post" action="<?= e(url('users/search')) ?>">
    <?= csrf_field() ?>

    <div class="form-grid border-box" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px">
        <div>
            <label for="name"><?= e(__('Name')) ?></label>
            <input type="text" name="name" id="name" value="<?= e($name) ?>" class="fullwidth">
        </div>
        <div>
            <label for="email"><?= e(__('Email')) ?></label>
            <input type="text" name="email" id="email" value="<?= e($email) ?>" class="fullwidth">
        </div>
        <div>
            <label for="ip"><?= e(__('IP')) ?></label>
            <input type="text" name="ip" id="ip" value="<?= e($ip) ?>" class="fullwidth">
        </div>
        <div>
            <label for="class"><?= e(__('Class')) ?></label>
            <select name="class" id="class" class="fullwidth">
                <option value=""><?= e(__('Any')) ?></option>
                <?php foreach ($groups as $g) : ?>
                    <option value="<?= (int) $g['group_id'] ?>"
                        <?= $class === (string) $g['group_id'] ? 'selected' : '' ?>>
                        <?= e($g['level'] ?? '') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="member"><?= e(__('Status')) ?></label>
            <select name="member" id="member" class="fullwidth">
                <option value="">--</option>
                <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>
                    <?= e(__('Confirmed')) ?>
                </option>
                <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>
                    <?= e(__('Pending')) ?>
                </option>
            </select>
        </div>
        <div>
            <label for="account"><?= e(__('Enabled')) ?></label>
            <select name="account" id="account" class="fullwidth">
                <option value="">--</option>
                <option value="yes" <?= $enabled === 'yes' ? 'selected' : '' ?>><?= e(__('Yes')) ?></option>
                <option value="no" <?= $enabled === 'no' ? 'selected' : '' ?>><?= e(__('No')) ?></option>
            </select>
        </div>
        <div>
            <label for="warned"><?= e(__('Warned')) ?></label>
            <select name="warned" id="warned" class="fullwidth">
                <option value="">--</option>
                <option value="yes" <?= $warned === 'yes' ? 'selected' : '' ?>><?= e(__('Yes')) ?></option>
                <option value="no" <?= $warned === 'no' ? 'selected' : '' ?>><?= e(__('No')) ?></option>
            </select>
        </div>
        <div>
            <label for="ratio"><?= e(__('Ratio')) ?> </label>
            <input type="text" name="ratio" id="ratio" value="<?= e($ratio) ?>" class="fullwidth">
        </div>
        <div>
            <label for="uploaded"><?= e(__('Uploaded')) ?> </label>
            <input type="text" name="uploaded" id="uploaded" value="<?= e($uploaded) ?>"
                   placeholder="10GB" class="fullwidth">
        </div>
        <div>
            <label for="downloaded"><?= e(__('Downloaded')) ?> </label>
            <input type="text" name="downloaded" id="downloaded" value="<?= e($downloaded) ?>"
                   placeholder="10GB" class="fullwidth">
        </div>
    </div>

    <p class="text-center" style="margin-top:16px">
        <a href="<?= e(url('users/search')) ?>" class="ttbtn"><?= e(__('Reset')) ?></a>
        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
    </p>
</form>
<!-- === /Search filters form === -->

<br>

<!-- === Results + bulk actions form === -->
<form method="post" action="<?= e(url('users/searchsubmit')) ?>" id="searchresult">
    <?= csrf_field() ?>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Name')) ?></th>
                    <th><?= e(__('IP')) ?></th>
                    <th><?= e(__('Email')) ?></th>
                    <th><?= e(__('Joined')) ?></th>
                    <th><?= e(__('Last Seen')) ?></th>
                    <th><?= e(__('Status')) ?></th>
                    <th><?= e(__('Enabled')) ?></th>
                    <th><?= e(__('Ratio')) ?></th>
                    <th><?= e(__('Uploaded')) ?></th>
                    <th><?= e(__('Downloaded')) ?></th>
                    <th><?= e(__('Class')) ?></th>
                    <th>
                        <input type="checkbox" onclick="checkAll(this.form.id)">
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row) :
                $up       = (float) ($row['uploaded'] ?? 0);
                $down     = (float) ($row['downloaded'] ?? 0);
                $ratioVal = $down > 0 ? number_format($up / $down, 2) : '---';
                ?>
                <tr>
                    <td><b><?= coloredname((int) $row['id']) ?></b></td>
                    <td><?= e($row['ip'] ?? '') ?></td>
                    <td><?= e($row['email'] ?? '') ?></td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?></td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($row['last_access'] ?? '')))) ?></td>
                    <td><?= e($row['status'] ?? '') ?></td>
                    <td><?= e($row['enabled'] ?? '') ?></td>
                    <td><?= get_ratio_color($ratioVal) ?></td>
                    <td><?= mksize((int) $up) ?></td>
                    <td><?= mksize((int) $down) ?></td>
                    <td><?= e(get_user_class_name((int) ($row['class'] ?? 0))) ?></td>
                    <td>
                        <input type="checkbox" name="ids[]" value="<?= (int) $row['id'] ?>">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?= $pager ?>

    <!-- === Bulk action buttons === -->
    <div class="border-box rounded p-3 text-center">
        <button type="submit" name="action" value="enable" class="ttbtn">
            <?= e(__('Enable')) ?>
        </button>
        <button type="submit" name="action" value="disable" class="ttbtn">
            <?= e(__('Disable')) ?>
        </button>
        <button type="submit" name="action" value="warn" class="ttbtn">
            <?= e(__('Warn')) ?>
        </button>
        <button type="submit" name="action" value="unwarn" class="ttbtn">
            <?= e(__('Unwarn')) ?>
        </button>
        <button type="submit" name="action" value="downloadban" class="ttbtn"
                onclick="return confirm('Ban selected users?');">
            <?= e(__('Do Download Ban')) ?>
        </button>
        <button type="submit" name="action" value="undownloadban" class="ttbtn">
            <?= e(__('Lift Download Ban')) ?>
        </button>

        <br><br>
        <label for="comment"><?= e(__('Mod Comment')) ?> / <?= e(__('Reason')) ?></label>
        <input type="text" name="comment" id="comment" class="fullwidth"
               style="max-width:400px;margin:8px auto;display:block">
    </div>
    <!-- === /Bulk action buttons === -->
</form>
<!-- === /Results + bulk actions form === -->

<?php
block_end();
theme_admin_footer();