<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Public member list with search, class filter, and letter index.
 *
 * Requires view_users permission (or staff).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();

if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (($currentUser->view_users ?? '') !== 'yes' && !Auth::isStaff()) {
    redirect('home', __('No User View'), 'info');
}

// Collect filter parameters
$search = trim((string) get('search', ''));
$class  = (int) get('class', 0);
$letter = strtolower(trim((string) get('letter', '')));

$where  = ["u.status = 'confirmed'"];
$params = [];
$query  = [];

if ($search !== '') {
    $where[]  = 'u.username LIKE ?';
    $params[] = $search . '%';
    $query[]  = 'search=' . rawurlencode($search);
} elseif ($letter !== '' && preg_match('/^[a-z]$/', $letter)) {
    $where[]  = 'u.username LIKE ?';
    $params[] = $letter . '%';
    $query[]  = 'letter=' . $letter;
}

if ($class > 0) {
    $where[]  = 'u.class = ?';
    $params[] = $class;
    $query[]  = 'class=' . $class;
}

$sqlWhere = implode(' AND ', $where);
$baseUrl  = URLROOT . '/users/members?' . ($query !== [] ? implode('&', $query) . '&' : '');

$count = (int) DB::run(
    "SELECT COUNT(*) FROM users u WHERE $sqlWhere",
    $params
)->fetchColumn();

[$pager, $limit] = pagination(25, $count, $baseUrl);

$users = DB::run(
    "SELECT u.id, u.username, u.added, u.last_access, u.donated, u.class,
            g.level, c.name AS country_name, c.flagpic
     FROM users u
     INNER JOIN `groups` g ON g.group_id = u.class
     LEFT JOIN countries c ON c.id = u.country
     WHERE $sqlWhere
     ORDER BY u.username
     $limit",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

$groups = DB::run(
    'SELECT group_id, level FROM `groups` ORDER BY group_id ASC'
)->fetchAll(PDO::FETCH_ASSOC);

theme_header(__('Users'));
block_begin(__('Users'));
render_flash();
?>

<!-- === Search + class filter + letter index === -->
<div class="border-box rounded p-3">
    <form method="get" action="<?= e(url('users/members')) ?>">
        <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center">
            <input type="text" name="search" value="<?= e($search) ?>"
                   placeholder="<?= e(__('Search')) ?>" style="min-width:180px">

            <select name="class">
                <option value="0">(<?= e(__('Any Class')) ?>)</option>
                <?php foreach ($groups as $g) : ?>
                    <option value="<?= (int) $g['group_id'] ?>"
                        <?= $class === (int) $g['group_id'] ? 'selected' : '' ?>>
                        <?= e($g['level'] ?? '') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
        </div>
    </form>

    <p class="text-center" style="margin-top:12px">
        <a href="<?= e(url('users/members')) ?>"><b><?= e(__('All')) ?></b></a>
        <?php foreach (range('a', 'z') as $l) :
            $active = ($l === $letter);
            ?>
            -
            <?php if ($active) : ?>
                <b><?= strtoupper($l) ?></b>
            <?php else : ?>
                <a href="<?= e(url('users/members?letter=' . $l)) ?>">
                    <b><?= strtoupper($l) ?></b>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </p>
</div>
<!-- === /Search + class filter + letter index === -->

<br>

<!-- === Members table === -->
<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(__('Username')) ?></th>
                <th><?= e(__('Registered')) ?></th>
                <th><?= e(__('Last Access')) ?></th>
                <th><?= e(__('Class')) ?></th>
                <th><?= e(__('Country')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $row) :
            $flag = !empty($row['flagpic'])
                ? '<img src="' . e(url('storage/theme/default/images/languages/' . $row['flagpic'])) . '"
                        title="' . e($row['country_name'] ?? '') . '" alt="" width="20">'
                : e(__('Unknown'));
            ?>
            <tr>
                <td>
                    <b><?= coloredname((int) $row['id']) ?></b>
                    <?php if ((float) ($row['donated'] ?? 0) > 0) : ?>
                        <i class="fa fa-star" style="color:orange" title="<?= e(__('Donated')) ?>"></i>
                    <?php endif; ?>
                </td>
                <td><?= e(date('j F y', strtotime(user_timezone_date($row['added'] ?? '')))) ?></td>
                <td><?= e(date('j F y', strtotime(user_timezone_date($row['last_access'] ?? '')))) ?></td>
                <td><?= e($row['level'] ?? '') ?></td>
                <td><?= $flag ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<!-- === /Members table === -->

<?= $pager ?>

<?php
block_end();
theme_footer();