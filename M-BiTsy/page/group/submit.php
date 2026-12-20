<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Create or update a user group (staff only).
 *
 * group_id < 1 → INSERT
 * group_id >= 1 → UPDATE
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

if (!Auth::isStaff()) {
    redirect('home', __('No Permission'), 'info');
}

if (!is_post() || !csrf_verify()) {
    redirect('group/view', __('Nothing Selected'), 'info');
}

// ------------------------------------------------------------------
// Collect & validate input
// ------------------------------------------------------------------
$groupId      = input_int('group_id', 0);
$level        = input_string('level');
$color        = input_string('Color', '#856A00');
$permissionId = input_int('permission_id', 0);
$maxSlots     = input_int('maxslots', 0);
$staffPage    = input_string('staff_page', 'no') === 'yes' ? 'yes' : 'no';
$staffPublic  = input_string('staff_public', 'no') === 'yes' ? 'yes' : 'no';
$staffSort    = input_int('staff_sort', 0);

if ($level === '' || $permissionId < 1) {
    redirect('group/view', __('Missing Form Data'), 'info');
}

// Ensure colour has a leading #
if ($color !== '' && $color[0] !== '#') {
    $color = '#' . $color;
}

// ------------------------------------------------------------------
// Insert or update
// ------------------------------------------------------------------
if ($groupId < 1) {
    DB::run(
        'INSERT INTO groups (level, Color, permission_id, staff_page, staff_public, staff_sort, maxslots)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$level, $color, $permissionId, $staffPage, $staffPublic, $staffSort, $maxSlots]
    );

    redirect('group/view', __('Success'), 'success');
}

DB::run(
    'UPDATE groups SET
        level = ?, Color = ?, permission_id = ?,
        staff_page = ?, staff_public = ?, staff_sort = ?, maxslots = ?
     WHERE group_id = ?',
    [$level, $color, $permissionId, $staffPage, $staffPublic, $staffSort, $maxSlots, $groupId]
);

redirect('group/view', __('Update Complete'), 'success');