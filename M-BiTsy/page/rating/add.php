<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Add a torrent rating (1–5).
 *
 * Route: /rating/add/{torrentId}
 *
 * Prevents duplicate ratings from the same user and updates
 * the torrent aggregate counters.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

// ------------------------------------------------------------------
// Access checks
// ------------------------------------------------------------------
if (!Auth::check()) {
    redirect('authorise/login', __('No Permission'), 'info');
}

$currentUser = Auth::user();
$id          = (int) router_param(0, 0);

if ($id < 1) {
    redirect('home', __('Nothing Selected'), 'info');
}

if (!is_post()) {
    redirect('torrent/view/' . $id, __('Nothing Selected'), 'info');
}

csrf_verify() || redirect('torrent/view/' . $id, __('Invalid Request'), 'info');

// ------------------------------------------------------------------
// Validate rating value
// ------------------------------------------------------------------
$rating = input_int('rating', 0);

if ($rating < 1 || $rating > 5) {
    redirect('torrent/view/' . $id, __('Invalid Rating'), 'info');
}

// ------------------------------------------------------------------
// Prevent duplicate rating from the same user
// ------------------------------------------------------------------
$exists = DB::run(
    'SELECT torrent FROM ratings WHERE torrent = ? AND user = ?',
    [$id, $currentUser->id]
)->fetchColumn();

if ($exists) {
    redirect('torrent/view/' . $id, __('You Already Rated Torrent'), 'info');
}

// ------------------------------------------------------------------
// Insert rating + update torrent aggregates
// ------------------------------------------------------------------
DB::run(
    'INSERT INTO ratings (torrent, user, rating, added) VALUES (?, ?, ?, ?)',
    [$id, $currentUser->id, $rating, date('Y-m-d H:i:s')]
);

DB::run(
    'UPDATE torrents
     SET numratings = numratings + 1, ratingsum = ratingsum + ?
     WHERE id = ?',
    [$rating, $id]
);

redirect('torrent/view/' . $id, __('Rating Thank'), 'success');