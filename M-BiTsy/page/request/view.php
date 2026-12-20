<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Torrent request list with add / edit / fill / vote modals.
 *
 * Route: /request/view/{userId?}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

$currentUser = Auth::user();

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

if (empty(CONFIG['REQUESTSON'])) {
    redirect('home', __('Req Off'), 'info');
}

if (($currentUser->view_torrents ?? '') !== 'yes') {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Optional user filter
// ------------------------------------------------------------------
$filterUser = (int) router_param(0, 0);

$where  = '';
$params = [];

if ($filterUser > 0) {
    $where    = 'WHERE r.userid = ?';
    $params[] = $filterUser;
}

// ------------------------------------------------------------------
// Count + pagination
// ------------------------------------------------------------------
$count = (int) DB::run(
    "SELECT COUNT(*) FROM requests r $where",
    $params
)->fetchColumn();

[$pager, $limit] = pagination(
    30,
    $count,
    url('request/view' . ($filterUser > 0 ? '/' . $filterUser : '') . '?')
);

// ------------------------------------------------------------------
// Main query
// ------------------------------------------------------------------
$rows = DB::run(
    "SELECT r.*, c.name AS cat_name, c.parent_cat,
            u.username, u.privacy, u.uploaded, u.downloaded
     FROM requests r
     LEFT JOIN categories c ON c.id = r.cat
     LEFT JOIN users u ON u.id = r.userid
     $where
     ORDER BY r.added DESC
     $limit",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

$cats = DB::run(
    'SELECT id, name, parent_cat FROM categories ORDER BY parent_cat, name'
)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// Voters for requests on this page (single query)
// ------------------------------------------------------------------
$votersByReq = [];
$reqIds      = array_column($rows, 'id');

if ($reqIds !== []) {
    $placeholders = implode(',', array_fill(0, count($reqIds), '?'));

    $voterRows = DB::run(
        "SELECT ar.requestid, u.id AS userid, u.uploaded, u.downloaded
         FROM addedrequests ar
         INNER JOIN users u ON u.id = ar.userid
         WHERE ar.requestid IN ($placeholders)
         ORDER BY u.username ASC",
        array_map('intval', $reqIds)
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($voterRows as $v) {
        $votersByReq[(int) $v['requestid']][] = $v;
    }
}

$uid     = Auth::id();
$isStaff = Auth::isStaff();

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_header(__('Request'));
block_begin(__('Request'));
render_flash();
?>

<!-- === Action buttons === -->
<p class="text-center">
    <a href="#" class="ttbtn"
       onclick="document.getElementById('addReqModal').classList.add('open'); return false;">
        <?= e(__('Make Request')) ?>
    </a>
    <a class="ttbtn" href="<?= e(url('request/view/' . $uid)) ?>"><?= e(__('My Request')) ?></a>
    <a class="ttbtn" href="<?= e(url('request/view')) ?>"><?= e(__('All Request')) ?></a>
</p><br>
<!-- === /Action buttons === -->

<!-- === Request list + bulk delete === -->
<form method="post" action="<?= e(url('request/delete')) ?>">
    <?= csrf_field() ?>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(__('Requests')) ?></th>
                    <th><?= e(__('Type')) ?></th>
                    <th><?= e(__('Added')) ?></th>
                    <th><?= e(__('Added By')) ?></th>
                    <th><?= e(__('Filled')) ?></th>
                    <th><?= e(__('Votes')) ?></th>
                    <th><?= e(__('Comment')) ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $arr) :
                $rid     = (int) $arr['id'];
                $filled  = trim((string) ($arr['filled'] ?? ''));
                $canMod  = ($uid === (int) $arr['userid'] || $isStaff);
                $catLabel = trim(($arr['parent_cat'] ?? '') . ': ' . ($arr['cat_name'] ?? ''), ': ');
                ?>
                <tr>
                    <td>
                        <a href="#" class="req-detail"
                           data-id="<?= $rid ?>"
                           data-request="<?= e($arr['request'] ?? '') ?>"
                           data-cat="<?= e($catLabel) ?>"
                           data-descr="<?= e($arr['descr'] ?? '') ?>"
                           data-added="<?= e(date('j F y', strtotime(user_timezone_date($arr['added'] ?? '')))) ?>"
                           data-userid="<?= (int) $arr['userid'] ?>"
                           data-filled="<?= e($filled) ?>">
                            <b><?= e($arr['request'] ?? '') ?></b>
                        </a>
                    </td>
                    <td><?= e($catLabel) ?></td>
                    <td><?= e(date('j F y', strtotime(user_timezone_date($arr['added'] ?? '')))) ?></td>
                    <td><?= coloredname((int) $arr['userid']) ?></td>
                    <td>
                        <?php if ($filled !== '') : ?>
                            <a href="<?= e($filled) ?>" target="_blank" rel="noopener" class="text-success">
                                <b><?= e(__('Yes')) ?></b>
                            </a>
                        <?php else : ?>
                            <span class="text-danger"><b><?= e(__('No')) ?></b></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="#" class="req-vote"
                           data-id="<?= $rid ?>"
                           data-hits="<?= (int) $arr['hits'] ?>">
                            <?= (int) $arr['hits'] ?>
                        </a>
                    </td>
                    <td>
                        <a href="<?= e(url('comment/view/' . $rid . '/req')) ?>">
                            <?= (int) $arr['comments'] ?>
                        </a>
                    </td>
                    <td>
                        <?php if ($canMod) : ?>
                            <input type="checkbox" name="ids[]" value="<?= $rid ?>">
                            <a href="#" class="req-edit"
                               title="<?= e(__('Edit')) ?>"
                               data-id="<?= $rid ?>"
                               data-cat="<?= (int) ($arr['cat'] ?? 0) ?>"
                               data-request="<?= e($arr['request'] ?? '') ?>"
                               data-descr="<?= e($arr['descr'] ?? '') ?>"
                               data-filled="<?= e($filled) ?>"
                               data-filledby="<?= (int) ($arr['filledby'] ?? 0) ?>">
                                <i class="fa fa-edit"></i>
                            </a>
                        <?php endif; ?>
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
<!-- === /Request list + bulk delete === -->

<?= $pager ?>

<!-- === Add request modal === -->
<form method="post" action="<?= e(url('request/confirmreq')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="addReqModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <p class="small text-center"><?= e(__('Make Request')) ?></p>
                    <div class="form-group">
                        <input type="text" name="requesttitle" class="form-control"
                               placeholder="<?= e(__('Title')) ?>" required>
                    </div>
                    <div class="form-group">
                        <select name="cat" class="form-control" required>
                            <option value="0"><?= e(__('Type')) ?></option>
                            <?php foreach ($cats as $c) : ?>
                                <option value="<?= (int) $c['id'] ?>">
                                    <?= e($c['parent_cat'] . ': ' . $c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <textarea name="descr" class="form-control" rows="6"
                                  placeholder="<?= e(__('Description')) ?>"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('addReqModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Add request modal === -->

<!-- === Detail / fill modal === -->
<div class="modal" id="detailModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-body">
                <p><b><?= e(__('Request')) ?>:</b> <span id="d_request"></span></p>
                <p><b><?= e(__('Category')) ?>:</b> <span id="d_cat"></span></p>
                <p><b><?= e(__('Description')) ?>:</b> <span id="d_descr"></span></p>
                <p><b><?= e(__('Added')) ?>:</b> <span id="d_added"></span></p>
                <p><b><?= e(__('Added By')) ?>:</b> <span id="d_by"></span></p>
                <p id="d_filled_row" class="text-success" style="display:none">
                    <b><?= e(__('URL')) ?>:</b>
                    <a id="d_filled_link" href="#" target="_blank" rel="noopener"></a>
                </p>
                <div id="d_fill_form" style="display:none">
                    <p>
                        <a id="d_vote_link" href="#"><b><?= e(__('Vote For This')) ?></b></a>
                    </p>
                    <p class="small"><?= e(__('Type Direct Url Here')) ?></p>
                    <form method="post" action="" id="d_fill_action">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <input type="text" name="filledurl" id="d_filledurl"
                                   class="form-control" placeholder="https://…">
                        </div>
                        <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                    </form>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ttbtn"
                        onclick="document.getElementById('detailModal').classList.remove('open')">
                    <?= e(__('Close')) ?>
                </button>
            </div>
        </div>
    </div>
</div>
<!-- === /Detail / fill modal === -->

<!-- === Votes modal === -->
<div class="modal" id="voteModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-body">
                <p class="text-center">
                    <a id="v_vote_link" href="#"><b><?= e(__('Vote For This')) ?></b></a>
                </p>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th><?= e(__('Username')) ?></th>
                                <th><?= e(__('Uploaded')) ?></th>
                                <th><?= e(__('Downloaded')) ?></th>
                                <th><?= e(__('Ratio')) ?></th>
                            </tr>
                        </thead>
                        <tbody id="v_body"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ttbtn"
                        onclick="document.getElementById('voteModal').classList.remove('open')">
                    <?= e(__('Close')) ?>
                </button>
            </div>
        </div>
    </div>
</div>
<!-- === /Votes modal === -->

<!-- === Edit modal === -->
<form method="post" action="<?= e(url('request/edit')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="editModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="hidden" name="id" id="e_id" value="0">
                    <div class="form-group">
                        <label><?= e(__('Category')) ?></label>
                        <select name="cat" id="e_cat" class="form-control">
                            <?php foreach ($cats as $c) : ?>
                                <option value="<?= (int) $c['id'] ?>">
                                    <?= e($c['parent_cat'] . ': ' . $c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><?= e(__('Name')) ?></label>
                        <input type="text" name="request" id="e_request" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><?= e(__('Description')) ?></label>
                        <textarea name="descr" id="e_descr" class="form-control" rows="5"></textarea>
                    </div>
                    <div class="form-group">
                        <label><?= e(__('URL')) ?></label>
                        <input type="text" name="filled" id="e_filled" class="form-control">
                    </div>
                    <div class="form-group">
                        <label><?= e(__('Filled By')) ?></label>
                        <input type="number" name="filledby" id="e_filledby" class="form-control" min="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('editModal').classList.remove('open')">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Save')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Edit modal === -->

<script>
// Data passed from PHP for the modals
const votersByReq = <?= json_encode($votersByReq, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const fillBase = <?= json_encode(url('request/reqfilled/')) ?>;
const voteBase = <?= json_encode(url('request/addvote/')) ?>;
const nameById = <?= json_encode(
    array_column(
        array_map(
            static fn ($r) => ['id' => (int) $r['userid'], 'name' => (string) ($r['username'] ?? '')],
            $rows
        ),
        'name',
        'id'
    ),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) ?>;

function openModal(id) {
    document.getElementById(id).classList.add('open');
}

// Detail / fill modal
document.querySelectorAll('.req-detail').forEach(el => {
    el.addEventListener('click', function (e) {
        e.preventDefault();
        const id = this.dataset.id || '0';
        const filled = (this.dataset.filled || '').trim();

        document.getElementById('d_request').textContent = this.dataset.request || '';
        document.getElementById('d_cat').textContent = this.dataset.cat || '';
        document.getElementById('d_descr').textContent = this.dataset.descr || '';
        document.getElementById('d_added').textContent = this.dataset.added || '';
        document.getElementById('d_by').textContent = nameById[this.dataset.userid] || this.dataset.userid || '';

        document.getElementById('d_vote_link').href = voteBase + id;
        document.getElementById('d_fill_action').action = fillBase + id;

        if (filled) {
            document.getElementById('d_filled_row').style.display = '';
            const a = document.getElementById('d_filled_link');
            a.href = filled;
            a.textContent = filled;
            document.getElementById('d_fill_form').style.display = 'none';
        } else {
            document.getElementById('d_filled_row').style.display = 'none';
            document.getElementById('d_fill_form').style.display = '';
            document.getElementById('d_filledurl').value = '';
        }
        openModal('detailModal');
    });
});

// Votes modal
document.querySelectorAll('.req-vote').forEach(el => {
    el.addEventListener('click', function (e) {
        e.preventDefault();
        const id = this.dataset.id || '0';
        document.getElementById('v_vote_link').href = voteBase + id;

        const body = document.getElementById('v_body');
        body.innerHTML = '';
        const list = votersByReq[id] || votersByReq[parseInt(id, 10)] || [];

        list.forEach(v => {
            const up = Number(v.uploaded || 0);
            const dn = Number(v.downloaded || 0);
            const ratio = dn > 0 ? (up / dn).toFixed(1) : '---';
            const tr = document.createElement('tr');
            tr.innerHTML =
                '<td><b>' + (v.userid || '') + '</b></td>' +
                '<td>' + formatSize(up) + '</td>' +
                '<td>' + formatSize(dn) + '</td>' +
                '<td>' + ratio + '</td>';
            body.appendChild(tr);
        });

        if (!list.length) {
            body.innerHTML = '<tr><td colspan="4" class="text-center">—</td></tr>';
        }
        openModal('voteModal');
    });
});

// Edit modal
document.querySelectorAll('.req-edit').forEach(el => {
    el.addEventListener('click', function (e) {
        e.preventDefault();
        document.getElementById('e_id').value = this.dataset.id || '0';
        document.getElementById('e_cat').value = this.dataset.cat || '0';
        document.getElementById('e_request').value = this.dataset.request || '';
        document.getElementById('e_descr').value = this.dataset.descr || '';
        document.getElementById('e_filled').value = this.dataset.filled || '';
        document.getElementById('e_filledby').value = this.dataset.filledby || '0';
        openModal('editModal');
    });
});

function formatSize(bytes) {
    const u = ['B', 'kB', 'MB', 'GB', 'TB'];
    let i = 0, n = Number(bytes) || 0;
    while (n >= 1024 && i < u.length - 1) { n /= 1024; i++; }
    return n.toFixed(2) + ' ' + u[i];
}
</script>
<?php
block_end();
theme_footer();