<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\Auth;
use Backend\Libs\DB;
use PDO;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Torrent star ratings (1–5).
 *
 * Table: ratings (torrent, user, rating, added)
 *
 * Public API:
 *   get()     — average, count, stars, current user rating
 *   overall() — average stars + vote count display
 *   rate()    — current user’s stars, or clickable rate forms
 *   stars()   — render filled / empty Font Awesome stars
 */
class RatingsHelper
{
    // =========================================================================
    // 1. Data
    // =========================================================================

    /**
     * Aggregate rating data for a torrent (and current user if logged in).
     *
     * $fallbackAvg / $fallbackCount are used when the ratings table is empty
     * but the torrent row still carries cached values.
     *
     * @return array{
     *   average: float,
     *   count: int,
     *   stars: int,
     *   user_rating: int|null
     * }
     */
    public static function get(
        int $id,
        float $fallbackAvg = 0.0,
        int $fallbackCount = 0
    ): array {
        $result = [
            'average'     => 0.0,
            'count'       => 0,
            'stars'       => 0,
            'user_rating' => null,
        ];

        if ($id < 1) {
            return $result;
        }

        $row = DB::run(
            'SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 0) AS avg_rating
             FROM ratings
             WHERE torrent = ?',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        $count   = (int) ($row['cnt'] ?? $fallbackCount);
        $average = $count > 0
            ? (float) ($row['avg_rating'] ?? 0)
            : $fallbackAvg;

        $result['count']   = $count;
        $result['average'] = round($average, 2);
        $result['stars']   = $average > 0 ? (int) round($average) : 0;

        // Has the current user already rated?
        $userId = Auth::id();

        if ($userId > 0) {
            $existing = DB::run(
                'SELECT rating FROM ratings WHERE torrent = ? AND user = ? LIMIT 1',
                [$id, $userId]
            )->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $result['user_rating'] = (int) $existing['rating'];
            }
        }

        return $result;
    }

    // =========================================================================
    // 2. UI
    // =========================================================================

    /**
     * Render 1–5 stars (filled / empty).
     */
    public static function stars(int $filled, string $class = ''): string
    {
        $filled = max(0, min(5, $filled));
        $html   = '<span class="stars ' . e($class) . '">';

        for ($i = 1; $i <= 5; $i++) {
            $html .= $i <= $filled
                ? '<i class="fa fa-star" aria-hidden="true"></i>'
                : '<i class="fa fa-star-o" aria-hidden="true"></i>';
        }

        return $html . '</span>';
    }

    /**
     * Overall rating display (average + vote count).
     */
    public static function overall(
        int $id,
        float $fallbackAvg = 0.0,
        int $fallbackCount = 0
    ): string {
        if ($id < 1) {
            return '';
        }

        $data = self::get($id, $fallbackAvg, $fallbackCount);

        if ($data['count'] < 1) {
            return '<div class="rating-overall">' . e(__('No rating yet')) . '</div>';
        }

        return '<div class="rating-overall">'
             . self::stars($data['stars'], 'overall-stars')
             . ' <span class="rating-value">' . number_format($data['average'], 1) . ' / 5</span>'
             . ' <span class="rating-votes">(' . number_format($data['count']) . ')</span>'
             . '</div>';
    }

    /**
     * Current user’s rating, or 5 clickable star forms if not yet rated.
     * Guests get a login link.
     */
    public static function rate(int $id): string
    {
        if ($id < 1) {
            return '';
        }

        if (!Auth::check() || Auth::id() < 1) {
            return '<div class="rating-user">'
                 . '<a href="' . e(url('authorise/login')) . '">'
                 . e(__('Login to rate'))
                 . '</a></div>';
        }

        $data = self::get($id);

        // Already rated — show static stars
        if ($data['user_rating'] !== null) {
            return '<div class="rating-user">'
                 . '<strong>' . e(__('Your rating')) . ':</strong> '
                 . self::stars($data['user_rating'], 'user-stars')
                 . '</div>';
        }

        // Not yet rated — one POST form per star value
        $html = '<div class="rating-user rate-stars">';
        $html .= '<strong>' . e(__('Rate this')) . ':</strong> ';

        for ($i = 1; $i <= 5; $i++) {
            $html .= '<form method="post" action="' . e(url('rating/add/' . $id)) . '" class="d-inline rating-star-form">';
            $html .= function_exists('csrf_field') ? csrf_field() : '';
            $html .= '<input type="hidden" name="rating" value="' . $i . '">';
            $html .= '<button type="submit" class="star-btn" title="' . $i . '">'
                   . '<i class="fa fa-star-o" aria-hidden="true"></i>'
                   . '</button>';
            $html .= '</form>';
        }

        return $html . '</div>';
    }
}