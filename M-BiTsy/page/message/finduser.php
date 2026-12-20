<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * AJAX username autocomplete for compose form.
 *
 * Expects POST keyword (min 2 chars).
 * Returns a simple <ul> list of matching usernames.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access + input checks
// ------------------------------------------------------------------
if (!Auth::check() || !is_post()) {
    http_response_code(403);
    exit;
}

$keyword = trim(input_string('keyword'));

if ($keyword === '' || mb_strlen($keyword) < 2) {
    exit;
}

// ------------------------------------------------------------------
// Lookup matching usernames
// ------------------------------------------------------------------
$result = DB::run(
    'SELECT id, username
     FROM users
     WHERE username LIKE ?
     ORDER BY username
     LIMIT 8',
    [$keyword . '%']
)->fetchAll(PDO::FETCH_ASSOC);

if ($result === []) {
    exit;
}

// ------------------------------------------------------------------
// Output suggestion list (consumed by compose JS)
// ------------------------------------------------------------------
echo '<ul id="country-list">';

foreach ($result as $user) {
    $name = e($user['username'] ?? '');
    echo '<li onclick="userCountry(\'' . $name . '\')">' . $name . '</li>';
}

echo '</ul>';
exit;