<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * BitTorrent client management (staff only).
 *
 * Two modes:
 *  - peers  → currently connected clients (from peers table)
 *  - client → banned / known clients (from clients table)
 *
 * Route: /client/view/{peers|client}
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

// ------------------------------------------------------------------
// Mode selection
// ------------------------------------------------------------------
$type = (string) router_param(0, 'peers');

if (!in_array($type, ['peers', 'client'], true)) {
    $type = 'peers';
}

$clients = [];

if ($type === 'client') {
    // Banned / known clients stored in the clients table
    $rows = DB::run(
        'SELECT agent_id, agent_name, match_type, match_value, hits, blocked
         FROM clients
         ORDER BY agent_id DESC'
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $client) {
        $clients[] = [
            'id'          => (int) $client['agent_id'],
            'type'        => $client['agent_name'],
            'match_type'  => $client['match_type'],
            'match_value' => $client['match_value'],
            'hits'        => (int) $client['hits'],
            'blocked'     => (int) $client['blocked'],
            'connected'   => 'no',
        ];
    }
} else {
    // Currently connected peer clients
    $peers = DB::run(
        'SELECT DISTINCT client FROM peers'
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($peers as $peer) {
        $peerId = DB::run(
            'SELECT peer_id FROM peers WHERE client = ? LIMIT 1',
            [$peer['client']]
        )->fetchColumn();

        $clients[] = [
            'id'          => 0,
            'type'        => $peer['client'],
            'match_type'  => 'peer_id',          // default suggestion when adding
            'match_value' => (string) $peerId,
            'hits'        => 0,
            'blocked'     => 0,
            'connected'   => 'yes',
        ];
    }
}

// ------------------------------------------------------------------
// View
// ------------------------------------------------------------------
theme_admin_header(__('Clients'));
block_begin(__('Clients'));
theme_admin_panel();
render_flash();
?>

<!-- === Mode switcher === -->
<div class="text-center">
    <a href="<?= e(url('client/view/peers')) ?>"><?= e(__('Current')) ?></a> -
    <a href="<?= e(url('client/view/client')) ?>"><?= e(__('Banned')) ?></a>
</div>
<!-- === /Mode switcher === -->

<?php if ($type === 'client') : ?>
    <!-- === Add client button === --><br>
    <div class="text-center">
        <a href="#" class="ttbtn" onclick="
            document.getElementById('agent_name').value = '';
            document.getElementById('match_type').value = 'peer_id';
            document.getElementById('match_value').value = '';
            document.getElementById('clientModal').classList.add('open');
            return false;
        "><?= e(__('Add')) ?></a>
    </div>
    <!-- === /Add client button === -->
<?php endif; ?>

<!-- === Clients table === -->
<div class="table-responsive p-3">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(__('Client')) ?></th>
                <th><?= e(__('Match Type')) ?></th>
                <th><?= e(__('Match Value')) ?></th>
                <th><?= e(__('Hits')) ?></th>
                <th><?= e(__('Blocked')) ?></th>
                <th><?= e(__('Action')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($clients as $row) :
            $blockedHtml = ((int) ($row['blocked'] ?? 0) === 1)
                ? '<span style="color:green"><b>' . e(__('Yes')) . '</b></span>'
                : '<span style="color:red"><b>' . e(__('No')) . '</b></span>';
            ?>
            <tr>
                <td><?= e($row['type'] ?? '') ?></td>
                <td><?= e($row['match_type'] ?? '') ?></td>
                <td><?= e($row['match_value'] ?? '') ?></td>
                <td><?= (int) ($row['hits'] ?? 0) ?></td>
                <td><?= $blockedHtml ?></td>
                <td>
                    <?php if ((int) ($row['id'] ?? 0) === 0) : ?>
                        <a href="javascript:;"
                           class="clientAttr"
                           data-agent_name="<?= e($row['type'] ?? '') ?>"
                           data-match_type="<?= e($row['match_type'] ?? 'peer_id') ?>"
                           data-match_value="<?= e($row['match_value'] ?? '') ?>">
                            <i class="fa fa-plus"></i>
                        </a>
                    <?php else : ?>
                        <a href="<?= e(url('client/delete/' . (int) $row['id'])) ?>">
                            <i class="fa fa-trash"></i>
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<!-- === /Clients table === -->

<script>
// Pre-fill modal from a connected peer row
document.querySelectorAll('.clientAttr').forEach(function (el) {
    el.addEventListener('click', function () {
        document.getElementById('agent_name').value  = this.dataset.agent_name  || '';
        document.getElementById('match_type').value  = this.dataset.match_type  || 'peer_id';
        document.getElementById('match_value').value = this.dataset.match_value || '';
        document.getElementById('clientModal').classList.add('open');
    });
});
</script>

<!-- === Add client modal === -->
<form method="post" action="<?= e(url('client/submit')) ?>">
    <?= csrf_field() ?>
    <div class="modal" id="clientModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body">
                    <input type="text" name="agent_name" id="agent_name"
                           class="form-control fullwidth mb-2"
                           placeholder="<?= e(__('Client name')) ?>">

                    <select name="match_type" id="match_type" class="form-control fullwidth mb-2">
                        <option value="peer_id"><?= e(__('peer_id')) ?></option>
                        <option value="peer_prefix"><?= e(__('peer_prefix')) ?></option>
                        <option value="user_agent"><?= e(__('user_agent')) ?></option>
                    </select>

                    <input type="text" name="match_value" id="match_value"
                           class="form-control fullwidth"
                           placeholder="<?= e(__('Match value (peer_id / prefix / UA)')) ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="ttbtn"
                            onclick="document.getElementById('clientModal').classList.remove('open');">
                        <?= e(__('Close')) ?>
                    </button>
                    <button type="submit" class="ttbtn"><?= e(__('Submit')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
<!-- === /Add client modal === -->

<?php
block_end();
theme_admin_footer();