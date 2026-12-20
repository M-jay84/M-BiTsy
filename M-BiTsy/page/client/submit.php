<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Add a BitTorrent client rule (staff only).
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('client/view/client', __('Invalid Request'), 'info');
}

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$agentName  = input_string('agent_name');
$matchType  = input_string('match_type');
$matchValue = input_string('match_value');

$allowedTypes = ['peer_id', 'peer_prefix', 'user_agent'];

if ($agentName === '' || $matchValue === '' || !in_array($matchType, $allowedTypes, true)) {
    redirect('client/view/client', __('Missing or invalid form data'), 'info');
}

// Optional: store the current staff id in addedby
$addedBy = Auth::id() ?? 0;   // adjust to whatever your Auth helper exposes

// ------------------------------------------------------------------
// Insert the new client rule
// ------------------------------------------------------------------
try {
    DB::run(
        'INSERT INTO clients
            (agent_name, match_type, match_value, hits, blocked, comment, ins_date, addedby)
         VALUES
            (?, ?, ?, 0, 1, ?, CURRENT_TIMESTAMP, ?)',
        [$agentName, $matchType, $matchValue, '', $addedBy]
    );
} catch (PDOException $e) {
    // UNIQUE KEY match_signature (match_type, match_value) collision
    redirect('client/view/client', __('This match rule already exists'), 'info');
}

redirect('client/view/client', __('Success'), 'success');