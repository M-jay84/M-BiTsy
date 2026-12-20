<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\DB;
use PDO;
use Throwable;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Media metadata lookup (TMDB / OMDb / RAWG) for torrents.
 *
 * Flow:
 *   1. Form field: input()
 *   2. After upload/edit: submit($torrentId, $link)
 *   3. Display: getDetails()
 *
 * Config keys:
 *   CONFIG['_TMDBAPIKEY']
 *   CONFIG['_OMDBAPIKEY']
 *   CONFIG['_RAWGAPIKEY']
 *   CONFIG['_TMDBLANG']
 *   TMDB_PATH  — disk folder for local poster files
 */
class TmdbHelper
{
    // =========================================================================
    // 1. Form / submit
    // =========================================================================

    /**
     * Optional provider URL field for the torrent form.
     * Returns empty string when no API keys are configured.
     */
    public static function input(string $link = ''): string
    {
        $tmdbKey = (string) (CONFIG['_TMDBAPIKEY'] ?? '');
        $omdbKey = (string) (CONFIG['_OMDBAPIKEY'] ?? '');
        $rawgKey = (string) (CONFIG['_RAWGAPIKEY'] ?? '');

        if ($tmdbKey === '' && $omdbKey === '' && $rawgKey === '') {
            return '';
        }

        $providers = [];

        if ($tmdbKey !== '') {
            $providers[] = 'TMDB';
        }
        if ($omdbKey !== '') {
            $providers[] = 'IMDb / OMDb';
        }
        if ($rawgKey !== '') {
            $providers[] = 'RAWG';
        }

        return '<div class="form-group tmdb-input">'
            . '<label for="tmdb">' . e(__('Media link (optional)')) . '</label>'
            . '<input type="url" name="tmdb" id="tmdb" class="form-control" maxlength="100" '
            . 'value="' . e($link) . '" '
            . 'placeholder="' . e(__('TMDB, IMDb or RAWG URL')) . '">'
            . '<small>' . e((__('Supported providers')) . ': ' . implode(', ', $providers))
            . '</small></div>';
    }

    /**
     * Fetch metadata for a provider link and store it + local poster.
     *
     * @return array{
     *   success: bool,
     *   message?: string,
     *   skipped?: bool,
     *   provider?: string,
     *   data?: array<string, mixed>,
     *   poster?: string
     * }
     */
    public static function submit(int $torrentId, string $tmdb = ''): array
    {
        $tmdbKey = (string) (CONFIG['_TMDBAPIKEY'] ?? '');
        $omdbKey = (string) (CONFIG['_OMDBAPIKEY'] ?? '');
        $rawgKey = (string) (CONFIG['_RAWGAPIKEY'] ?? '');

        if ($tmdbKey === '' && $omdbKey === '' && $rawgKey === '') {
            return [
                'success' => false,
                'message' => __('API keys are not configured.'),
            ];
        }

        if ($torrentId < 1) {
            return [
                'success' => false,
                'message' => __('Invalid torrent ID.'),
            ];
        }

        $link = trim($tmdb);

        if ($link === '') {
            return [
                'success' => true,
                'skipped' => true,
                'message' => __('No media link supplied. Existing metadata was left unchanged.'),
            ];
        }

        if (strlen($link) > 100) {
            return [
                'success' => false,
                'message' => __('The media link is too long.'),
            ];
        }

        try {
            $provider = self::identifyProvider($link);
            $data     = self::api_link($link);

            if ($data === []) {
                error(__('TMDB - The provider returned no metadata.'), 'warning');
            }

            // Download remote poster → local WebP (or original extension).
            $remoteImage = (string) ($data['image'] ?? '');
            $localPoster = '';

            if ($remoteImage !== '') {
                $saveDir = rtrim((string) TMDB_PATH, '/\\') . DIRECTORY_SEPARATOR;

                if (!is_dir($saveDir) && !@mkdir($saveDir, 0755, true) && !is_dir($saveDir)) {
                    error(__('TMDB - Unable to create poster directory.'), 'warning');
                }

                $saved = self::saveImage($remoteImage, $saveDir, $torrentId);

                if ($saved !== false) {
                    $localPoster = $saved;
                }
            }

            $releaseDate = self::sqlDate((string) ($data['date'] ?? ''));
            $idTmdb      = ($provider['provider'] === 'tmdb')
                ? (int) ($data['id_tmdb'] ?? 0)
                : 0;

            $values = [
                $idTmdb,
                (string) ($data['title'] ?? ''),
                (string) ($data['genre'] ?? ''),
                (string) ($data['plot'] ?? ''),
                (string) ($data['actor'] ?? ''), // remote URLs in name*character*url form
                $releaseDate,
                $remoteImage,
                (string) ($data['url'] ?? $link),
                (string) ($data['trailer'] ?? ''),
                (string) ($data['duration'] ?? ''),
                (string) ($data['producer'] ?? ''),
                $data['season'] ?? null,
                $data['episodes'] ?? null,
                (string) ($data['status'] ?? ''),
                (string) ($data['source'] ?? $provider['provider']),
                (string) ($data['type'] ?? ''),
                $torrentId,
            ];

            $existing = DB::run(
                'SELECT id FROM tmdb WHERE torrentid = ? LIMIT 1',
                [$torrentId]
            )->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                DB::run(
                    'UPDATE tmdb SET
                    id_tmdb = ?, title = ?, genre = ?, plot = ?, actor = ?,
                    date = ?, image = ?, url = ?, trailer = ?, duration = ?,
                    producer = ?, season = ?, episodes = ?, status = ?,
                    creator = ?, type = ?
                 WHERE torrentid = ?',
                    $values
                );
            } else {
                DB::run(
                    'INSERT INTO tmdb (
                    id_tmdb, title, genre, plot, actor, date, image, url,
                    trailer, duration, producer, season, episodes, status,
                    creator, type, torrentid
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    $values
                );
            }

            DB::run(
                'UPDATE torrents SET tmdb = ?, poster = ? WHERE id = ?',
                [$link, $localPoster, $torrentId]
            );

            return [
                'success'  => true,
                'provider' => $provider['provider'],
                'message'  => __('Metadata and poster successfully saved.'),
                'data'     => $data,
                'poster'   => $localPoster,
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    // =========================================================================
    // 2. Display helpers
    // =========================================================================

    /**
     * TMDB / OMDb / RAWG details for a torrent (empty array if none).
     *
     * Returns both original and alias keys (title/name, plot/descr, …)
     * so older templates keep working.
     *
     * @return array<string, mixed>
     */
    public static function getDetails(int $torrentId): array
    {
        if ($torrentId < 1) {
            return [];
        }

        $row = DB::run(
            'SELECT * FROM tmdb WHERE torrentid = ? LIMIT 1',
            [$torrentId]
        )->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return [];
        }

        $year = '';

        if (!empty($row['date'])) {
            $year = substr((string) $row['date'], 0, 4);
        }

        return [
            'title'    => (string) ($row['title'] ?? ''),
            'name'     => (string) ($row['title'] ?? ''),
            'plot'     => (string) ($row['plot'] ?? ''),
            'descr'    => (string) ($row['plot'] ?? ''),
            'genre'    => (string) ($row['genre'] ?? ''),
            'actor'    => (string) ($row['actor'] ?? ''),
            'actors'   => (string) ($row['actor'] ?? ''),
            'date'     => (string) ($row['date'] ?? ''),
            'year'     => $year,
            'image'    => (string) ($row['image'] ?? ''),
            'poster'   => (string) ($row['image'] ?? ''),
            'url'      => (string) ($row['url'] ?? ''),
            'trailer'  => (string) ($row['trailer'] ?? ''),
            'duration' => (string) ($row['duration'] ?? ''),
            'runtime'  => (string) ($row['duration'] ?? ''),
            'producer' => (string) ($row['producer'] ?? ''),
            'season'   => $row['season'] ?? null,
            'episodes' => $row['episodes'] ?? null,
            'status'   => (string) ($row['status'] ?? ''),
            'type'     => (string) ($row['type'] ?? ''),
            'source'   => (string) ($row['creator'] ?? ''),
            'id_tmdb'  => (int) ($row['id_tmdb'] ?? 0),
            '_raw'     => $row,
        ];
    }

    /**
     * Parse stored actor string into structured list.
     * Format: name*character*imageUrl joined by &
     *
     * @return list<array{name:string,character:string,image:string}>
     */
    public static function parseActors(string $raw, int $limit = 6): array
    {
        $list = [];

        foreach (explode('&', $raw) as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }

            $parts = explode('*', $chunk, 3);
            $name  = trim($parts[0] ?? '');

            if ($name === '') {
                continue;
            }

            $list[] = [
                'name'      => $name,
                'character' => trim($parts[1] ?? ''),
                'image'     => trim($parts[2] ?? ''), // full https://image.tmdb.org/... URL
            ];

            if (count($list) >= $limit) {
                break;
            }
        }

        return $list;
    }

    /**
     * Public API entry used by submit() and external callers.
     *
     * Detects the provider from the URL, then dispatches to the right lookup.
     *
     * @return array<string, mixed>
     */
    public static function api_link(string $link): array
    {
        $provider = self::identifyProvider($link);

        return match ($provider['provider']) {
            'tmdb' => self::requireKey('_TMDBAPIKEY', 'TMDB')
                ? self::tmdbLookup($provider['id'], $provider['type'])
                : error(__('TMDB - TMDB API key is not configured.'), 'warning'),
            'omdb' => self::requireKey('_OMDBAPIKEY', 'OMDb')
                ? self::omdbLookup($provider['id'])
                : error(__('TMDB - OMDb API key is not configured.'), 'warning'),
            'rawg' => self::requireKey('_RAWGAPIKEY', 'RAWG')
                ? self::rawgLookup($provider['id'])
                : error(__('TMDB - RAWG API key is not configured.'), 'warning'),
            default => error(__('TMDB - Unsupported provider.'), 'warning'),
        };
    }

    // =========================================================================
    // 3. Image download / convert
    // =========================================================================

    /**
     * Download a remote image and store as WebP when GD is available.
     *
     * @return string|false Final filename (e.g. "123.webp") or false
     */
    private static function saveImage(string $imageUrl, string $path, int $id): string|false
    {
        if (!function_exists('curl_init') || $id < 1) {
            return false;
        }

        $pathPart = (string) (parse_url($imageUrl, PHP_URL_PATH) ?? '');
        $tmpExt   = strtolower(pathinfo($pathPart, PATHINFO_EXTENSION));

        if (!in_array($tmpExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $tmpExt = 'jpg';
        }

        $tmpName = $id . '.' . $tmpExt;
        $tmpPath = rtrim($path, '/\\') . DIRECTORY_SEPARATOR . $tmpName;

        $ch = curl_init();

        if ($ch === false) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_URL            => $imageUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'TorrentMediaLookup/1.0',
        ]);

        $data     = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($data === false || $httpCode !== 200 || $error !== '') {
            return false;
        }

        if (file_put_contents($tmpPath, $data) === false) {
            return false;
        }

        $finalName = $id . '.webp';
        $finalPath = rtrim($path, '/\\') . DIRECTORY_SEPARATOR . $finalName;

        // Prefer WebP via GD when available.
        if (extension_loaded('gd') && function_exists('imagewebp')) {
            if ($tmpExt === 'webp') {
                if (@rename($tmpPath, $finalPath)) {
                    return $finalName;
                }

                return false;
            }

            $image = match ($tmpExt) {
                'jpg', 'jpeg' => @imagecreatefromjpeg($tmpPath),
                'png'         => @imagecreatefrompng($tmpPath),
                'gif'         => @imagecreatefromgif($tmpPath),
                default       => false,
            };

            if ($image !== false && $image !== null) {
                imagepalettetotruecolor($image);
                imagealphablending($image, true);
                imagesavealpha($image, true);

                $success = imagewebp($image, $finalPath, 85);
                imagedestroy($image);
                @unlink($tmpPath);

                if ($success) {
                    return $finalName;
                }
            }
        }

        // Fallback: keep original extension.
        $fallbackName = $id . '.' . $tmpExt;
        $fallbackPath = rtrim($path, '/\\') . DIRECTORY_SEPARATOR . $fallbackName;

        if ($tmpName !== $fallbackName) {
            @rename($tmpPath, $fallbackPath);
        }

        return is_file($fallbackPath) ? $fallbackName : false;
    }

    // =========================================================================
    // 4. Provider detection
    // =========================================================================

    /**
     * Parse a full provider URL into provider / type / id.
     *
     * Supported hosts:
     *   themoviedb.org / tmdb.org  → tmdb (movie|tv)
     *   imdb.com                   → omdb (tt…)
     *   rawg.io                    → rawg (slug)
     *
     * @return array{provider: string, type: string, id: string}
     */
    private static function identifyProvider(string $link): array
    {
        $parts = parse_url($link);

        if (
            $parts === false
            || empty($parts['host'])
            || empty($parts['path'])
        ) {
            error(__('TMDB - Please enter a full provider URL, not just a numeric ID.'), 'warning');
        }

        $host = strtolower((string) $parts['host']);
        $path = trim((string) $parts['path'], '/');

        if (
            str_contains($host, 'themoviedb.org')
            || str_contains($host, 'tmdb.org')
        ) {
            if (preg_match('~^(movie|tv)/(\d+)~', $path, $match)) {
                return [
                    'provider' => 'tmdb',
                    'type'     => $match[1] === 'tv' ? 'tv' : 'film',
                    'id'       => $match[2],
                ];
            }
        }

        if (str_contains($host, 'imdb.com') && preg_match('~^title/(tt\d+)~', $path, $match)) {
            return [
                'provider' => 'omdb',
                'type'     => 'imdb',
                'id'       => $match[1],
            ];
        }

        if (str_contains($host, 'rawg.io') && preg_match('~^games/([^/]+)~', $path, $match)) {
            return [
                'provider' => 'rawg',
                'type'     => 'game',
                'id'       => $match[1],
            ];
        }

        error(__('TMDB - Unsupported media URL.'), 'warning');
    }

    // =========================================================================
    // 5. Provider lookups
    // =========================================================================

    /**
     * TMDB movie / TV lookup (credits + videos appended).
     *
     * @return array<string, mixed>
     */
    private static function tmdbLookup(string $id, string $type): array
    {
        $endpoint = $type === 'tv' ? 'tv' : 'movie';

        $details = self::request(
            'https://api.themoviedb.org/3/' . $endpoint . '/' . rawurlencode($id),
            [
                'append_to_response' => 'credits,videos',
                'language'           => CONFIG['_TMDBLANG'],
            ],
            'tmdb'
        );

        $genres = [];
        foreach (($details['genres'] ?? []) as $genre) {
            if (!empty($genre['name'])) {
                $genres[] = (string) $genre['name'];
            }
        }

        // name*character*image, joined with &
        $actors = [];
        foreach (array_slice($details['credits']['cast'] ?? [], 0, 15) as $person) {
            $name      = (string) ($person['name'] ?? '');
            $character = (string) ($person['character'] ?? '');
            $image     = !empty($person['profile_path'])
                ? 'https://image.tmdb.org/t/p/w185' . $person['profile_path']
                : '';

            if ($name !== '') {
                $actors[] = $name . '*' . $character . '*' . $image;
            }
        }

        $trailer = '';
        foreach (($details['videos']['results'] ?? []) as $video) {
            if (
                ($video['site'] ?? '') === 'YouTube'
                && ($video['type'] ?? '') === 'Trailer'
                && !empty($video['key'])
            ) {
                $trailer = 'https://www.youtube.com/watch?v=' . $video['key'];
                break;
            }
        }

        $releaseDate = (string) ($details['release_date'] ?? $details['first_air_date'] ?? '');

        $companies = [];
        foreach (($details['production_companies'] ?? []) as $company) {
            if (!empty($company['name'])) {
                $companies[] = (string) $company['name'];
            }
        }

        $runtime = $details['runtime'] ?? '';
        if ($runtime === '' && !empty($details['episode_run_time'][0])) {
            $runtime = $details['episode_run_time'][0];
        }

        return [
            'source'   => 'tmdb',
            'id_tmdb'  => (int) $id,
            'title'    => (string) ($details['title'] ?? $details['name'] ?? ''),
            'genre'    => implode(', ', $genres),
            'plot'     => (string) ($details['overview'] ?? ''),
            'actor'    => implode('&', $actors),
            'date'     => $releaseDate,
            'image'    => !empty($details['poster_path'])
                ? 'https://image.tmdb.org/t/p/w500' . $details['poster_path']
                : '',
            'url'      => 'https://www.themoviedb.org/' . $endpoint . '/' . $id,
            'trailer'  => $trailer,
            'duration' => (string) $runtime,
            'producer' => implode(', ', $companies),
            'season'   => $details['number_of_seasons'] ?? null,
            'episodes' => $details['number_of_episodes'] ?? null,
            'status'   => (string) ($details['status'] ?? ''),
            'type'     => $type,
        ];
    }

    /**
     * OMDb / IMDb lookup by tt… id.
     *
     * @return array<string, mixed>
     */
    private static function omdbLookup(string $id): array
    {
        $data = self::request(
            'https://www.omdbapi.com/',
            [
                'i'      => $id,
                'plot'   => 'full',
                'apikey' => (string) (CONFIG['_OMDBAPIKEY'] ?? ''),
            ],
            'omdb'
        );

        if (($data['Response'] ?? '') !== 'True') {
            error(__('TMDB - %s OMDb title not found.', (string) $data['Error']), 'warning');
        }

        $actors = [];
        foreach (explode(', ', (string) ($data['Actors'] ?? '')) as $actor) {
            if ($actor !== '' && $actor !== 'N/A') {
                $actors[] = $actor . '**';
            }
        }

        $date = '';
        if (!empty($data['Released']) && $data['Released'] !== 'N/A') {
            $timestamp = strtotime((string) $data['Released']);
            if ($timestamp !== false) {
                $date = date('Y-m-d', $timestamp);
            }
        }

        $poster = (string) ($data['Poster'] ?? '');
        if ($poster === 'N/A') {
            $poster = '';
        }

        $imdbId = (string) ($data['imdbID'] ?? $id);

        return [
            'source'   => 'omdb',
            'id_tmdb'  => 0,
            'title'    => (string) ($data['Title'] ?? ''),
            'genre'    => (string) ($data['Genre'] ?? ''),
            'plot'     => (string) ($data['Plot'] ?? ''),
            'actor'    => implode('&', $actors),
            'date'     => $date,
            'image'    => $poster,
            'url'      => 'https://www.imdb.com/title/' . $imdbId . '/',
            'trailer'  => '',
            'duration' => (string) ($data['Runtime'] ?? ''),
            'producer' => (string) ($data['Director'] ?? ''),
            'season'   => isset($data['totalSeasons']) && is_numeric($data['totalSeasons'])
                ? (int) $data['totalSeasons']
                : null,
            'episodes' => null,
            'status'   => '',
            'type'     => 'imdb',
        ];
    }

    /**
     * RAWG game lookup by slug.
     *
     * @return array<string, mixed>
     */
    private static function rawgLookup(string $slug): array
    {
        $details = self::request(
            'https://api.rawg.io/api/games/' . rawurlencode($slug),
            ['key' => (string) (CONFIG['_RAWGAPIKEY'] ?? '')],
            'rawg'
        );

        $genres = [];
        foreach (($details['genres'] ?? []) as $genre) {
            if (!empty($genre['name'])) {
                $genres[] = (string) $genre['name'];
            }
        }

        $platforms = [];
        foreach (($details['platforms'] ?? []) as $platform) {
            if (!empty($platform['platform']['name'])) {
                $platforms[] = (string) $platform['platform']['name'];
            }
        }

        return [
            'source'   => 'rawg',
            'id_tmdb'  => 0,
            'title'    => (string) ($details['name'] ?? ''),
            'genre'    => implode(', ', $genres),
            'plot'     => strip_tags((string) ($details['description_raw'] ?? '')),
            'actor'    => '',
            'date'     => (string) ($details['released'] ?? ''),
            'image'    => (string) ($details['background_image'] ?? ''),
            'url'      => (string) ($details['website'] ?? ('https://rawg.io/games/' . $slug)),
            'trailer'  => '',
            'duration' => '',
            'producer' => implode(', ', $platforms),
            'season'   => null,
            'episodes' => null,
            'status'   => '',
            'type'     => 'game',
        ];
    }

    // =========================================================================
    // 6. HTTP / utils
    // =========================================================================

    /**
     * Shared cURL + JSON decode helper for all providers.
     *
     * TMDB accepts either a JWT-style key (Bearer) or a classic api_key param.
     *
     * @param array<string, scalar> $params
     * @return array<string, mixed>
     */
    private static function request(string $url, array $params = [], string $provider = ''): array
    {
        if (!function_exists('curl_init')) {
            error(__('TMDB - PHP cURL is not enabled.'), 'warning');
        }

        $headers = [];

        if ($provider === 'tmdb') {
            $key = (string) (CONFIG['_TMDBAPIKEY'] ?? '');

            // JWT-style key (two dots) → Bearer header; otherwise query api_key.
            if (substr_count($key, '.') === 2) {
                $headers[] = 'Authorization: Bearer ' . $key;
            } else {
                $params['api_key'] = $key;
            }
        }

        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($params);

        $ch = curl_init($url);

        if ($ch === false) {
            error(__('TMDB - Unable to initialise cURL.'), 'warning');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_USERAGENT      => 'TorrentMediaLookup/1.0',
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $response  = curl_exec($ch);
        $curlError = curl_error($ch);
        $status    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            error(__('TMDB - Connection error: %s', $curlError), 'warning');
        }

        $data = json_decode($response, true);

        if (!is_array($data)) {
            error(__('TMDB - Provider returned invalid JSON.'), 'warning');
        }

        if ($status < 200 || $status >= 300) {
            $message = $data['status_message']
                ?? $data['Error']
                ?? $data['detail']
                ?? ('HTTP ' . $status);

            error(__('TMDB - ' . (string) $message), 'warning');
        }

        return $data;
    }

    /**
     * Normalise a release date string to Y-m-d 00:00:00 (or null).
     */
    private static function sqlDate(string $date): ?string
    {
        if ($date === '') {
            return null;
        }

        $timestamp = strtotime($date);

        if ($timestamp === false) {
            return null;
        }

        return date('Y-m-d 00:00:00', $timestamp);
    }

    /**
     * Whether a given CONFIG key holds a non-empty API key.
     */
    private static function requireKey(string $configKey, string $label): bool
    {
        return (string) (CONFIG[$configKey] ?? '') !== '';
    }
}