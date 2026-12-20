<?php

declare(strict_types=1);

namespace Backend\Libs;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Site cache: Redis, Memcached, APCu, or disk files.
 *
 * Config:
 *   CONFIG['CACHE_TYPE']       redis | memcached | apcu | disk (default)
 *   CONFIG['REDIS_HOST'] / CONFIG['REDIS_PORT']
 *   CONFIG['MEMCACHE_HOST'] / CONFIG['MEMCACHE_PORT']
 *   CACHE_PATH                 directory for disk backend
 *   CONFIG['SITENAME']         key prefix
 *
 * Correct usage:
 *   $data = $cache->get($key);
 *
 *   if ($data === false) {
 *       // Cache miss or expired — fetch fresh data.
 *       $data = ... from DB ...
 *       $cache->set($key, $data, 900);
 *   }
 *
 * Expiry:
 *   Each cache entry has its own expiry.
 *   The expiry is supplied when calling set().
 *   Expired entries are treated as cache misses.
 *
 * Notes:
 *   - get() returns false on miss, expiry, or corruption.
 *   - Empty arrays are valid cache hits.
 *   - TTL is applied only in set().
 *   - Disk cleanup runs automatically occasionally.
 *   - Redis and Memcached handle expiry internally.
 */
class Cache
{
    // ------------------------------------------------------------------
    // Properties
    // ------------------------------------------------------------------
    private string $type = 'disk';
    private string $cacheDir;
    private string $prefix;
    private ?object $client = null;

    // =========================================================================
    // 1. Construction / backend selection
    // =========================================================================

    /**
     * Choose and initialise the cache backend.
     *
     * Prefer the configured type (redis / memcached / apcu); fall back to disk
     * when the preferred backend is unavailable. Occasionally cleans expired
     * disk files.
     */
    public function __construct()
    {
        $this->cacheDir = rtrim((string) CACHE_PATH, '/\\');

        // Preserve filesystem root if CACHE_PATH points to root
        if ($this->cacheDir === '') {
            $this->cacheDir = DIRECTORY_SEPARATOR;
        }

        // Prefix keys with a sanitised site name to avoid collisions
        $site = (string) (CONFIG['SITENAME'] ?? 'site');

        $this->prefix = preg_replace('/\W+/', '_', $site) . '_';

        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }

        $requested = strtolower(trim((string) (CONFIG['CACHE_TYPE'] ?? 'disk')));

        // Fall back to disk when the preferred backend is unavailable
        $this->type = match ($requested) {
            'apcu'                  => $this->initApcu(),
            'redis'                 => $this->initRedis(),
            'memcached', 'memcache' => $this->initMemcached(),
            default                 => 'disk',
        };

        // Occasionally remove expired or corrupt disk cache files
        // Approximately 1 in 100 requests performs a cleanup
        if ($this->type === 'disk' && mt_rand(1, 100) === 1) {
            $this->clean();
        }
    }

    /**
     * Try APCu; return 'apcu' when available, otherwise 'disk'.
     */
    private function initApcu(): string
    {
        if (function_exists('apcu_enabled') && apcu_enabled()) {
            return 'apcu';
        }

        return 'disk';
    }

    /**
     * Try Redis connection; return 'redis' on success, otherwise 'disk'.
     */
    private function initRedis(): string
    {
        if (!class_exists(\Redis::class)) {
            return 'disk';
        }

        try {
            $redis = new \Redis();

            $host = (string) (CONFIG['REDIS_HOST'] ?? '127.0.0.1');
            $port = (int) (CONFIG['REDIS_PORT'] ?? 6379);

            if ($redis->connect($host, $port, 1.5)) {
                $this->client = $redis;

                return 'redis';
            }
        } catch (\Throwable) {
            // Fall through to disk
        }

        return 'disk';
    }

    /**
     * Try Memcached connection; return 'memcached' on success, otherwise 'disk'.
     */
    private function initMemcached(): string
    {
        if (!class_exists(\Memcached::class)) {
            return 'disk';
        }

        try {
            $mem = new \Memcached();

            $host = (string) (CONFIG['MEMCACHE_HOST'] ?? '127.0.0.1');
            $port = (int) (CONFIG['MEMCACHE_PORT'] ?? 11211);

            $mem->addServer($host, $port);

            $this->client = $mem;

            return 'memcached';
        } catch (\Throwable) {
            return 'disk';
        }
    }

    // =========================================================================
    // 2. Public API
    // =========================================================================

    /**
     * Store a value for $expire seconds.
     *
     * Each cache key has its own expiry.
     *
     * Examples:
     *   $cache->set('latestuploads', $rows, 900);
     *   $cache->set('latestcomments', $rows, 300);
     *   $cache->set('userstats', $stats, 3600);
     *
     * Returns false when $expire <= 0 or the backend write fails.
     */
    public function set(string $key, mixed $value, int $expire = 0): bool
    {
        if ($key === '' || $expire <= 0) {
            return false;
        }

        $prefixedKey = $this->prefix . $key;

        return match ($this->type) {
            'apcu'      => apcu_store($prefixedKey, $value, $expire),
            'redis'     => $this->setRedis($prefixedKey, $value, $expire),
            'memcached' => $this->setMemcached($prefixedKey, $value, $expire),
            default     => $this->setDisk($key, $value, $expire),
        };
    }

    /**
     * Fetch a cached value.
     *
     * @param  int $expire Ignored — kept so old call sites that pass TTL still work.
     * @return mixed       Cached payload, or false on miss / expiry / error.
     */
    public function get(string $key, int $expire = 0): mixed
    {
        unset($expire); // Legacy argument only

        if ($key === '') {
            return false;
        }

        $prefixedKey = $this->prefix . $key;

        return match ($this->type) {
            'apcu'      => $this->getApcu($prefixedKey),
            'redis'     => $this->getRedis($prefixedKey),
            'memcached' => $this->getMemcached($prefixedKey),
            default     => $this->getDisk($key),
        };
    }

    /**
     * Delete a cache entry.
     *
     * Removes the disk cache file and, where applicable,
     * deletes the entry from the active cache backend.
     */
    public function delete(string $key): bool
    {
        if ($key === '') {
            return false;
        }

        // Delete the disk cache file
        $filePath = $this->getDiskPath($key);
        $diskDeleted = false;

        if (is_file($filePath)) {
            $diskDeleted = @unlink($filePath);
        }

        // Delete from the active cache backend
        $prefixedKey = $this->prefix . $key;

        $backendDeleted = match ($this->type) {
            'apcu'      => apcu_delete($prefixedKey),
            'redis'     => $this->client !== null && (bool) $this->client->del($prefixedKey),
            'memcached' => $this->client !== null && (bool) $this->client->delete($prefixedKey),
            'disk'      => false,
            default     => false,
        };

        return $diskDeleted || $backendDeleted;
    }

    /**
     * Active backend name: apcu | redis | memcached | disk.
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Remove expired or invalid disk cache files.
     *
     * This also removes entries that are no longer requested
     * by the application.
     *
     * Returns the number of files removed.
     */
    public function clean(): int
    {
        if ($this->type !== 'disk') {
            return 0;
        }

        $removed = 0;

        $files = glob(
            $this->cacheDir . DIRECTORY_SEPARATOR . '*.cache'
        );

        if ($files === false) {
            return 0;
        }

        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }

            $content = @file_get_contents($file);

            // Remove unreadable or empty files
            if ($content === false || $content === '') {
                if (@unlink($file)) {
                    $removed++;
                }

                continue;
            }

            $data = @unserialize($content, ['allowed_classes' => false]);

            // Remove corrupt or invalid cache entries
            if (
                !is_array($data) ||
                !array_key_exists('expires_at', $data) ||
                !is_numeric($data['expires_at']) ||
                !array_key_exists('payload', $data)
            ) {
                if (@unlink($file)) {
                    $removed++;
                }

                continue;
            }

            // Remove expired entries
            if (time() >= (int) $data['expires_at']) {
                if (@unlink($file)) {
                    $removed++;
                }
            }
        }

        return $removed;
    }

    /**
     * Delete all disk cache files.
     *
     * Only use when CACHE_PATH is dedicated to this cache.
     *
     * Returns the number of files deleted.
     */
    public function clear(): int
    {
        if ($this->type !== 'disk') {
            return 0;
        }

        $removed = 0;

        $files = glob(
            $this->cacheDir . DIRECTORY_SEPARATOR . '*.cache'
        );

        if ($files === false) {
            return 0;
        }

        foreach ($files as $file) {
            if (is_file($file) && @unlink($file)) {
                $removed++;
            }
        }

        return $removed;
    }

    // =========================================================================
    // 3. Backend helpers — APCu / Redis / Memcached
    // =========================================================================

    /**
     * Fetch from APCu; return false when the key is missing.
     */
    private function getApcu(string $prefixedKey): mixed
    {
        $success = false;

        $data = apcu_fetch($prefixedKey, $success);

        return $success ? $data : false;
    }

    /**
     * Store a value in Redis with TTL (seconds).
     */
    private function setRedis(
        string $prefixedKey,
        mixed $value,
        int $expire
    ): bool {
        if ($this->client === null) {
            return false;
        }

        return (bool) $this->client->setEx(
            $prefixedKey,
            $expire,
            serialize($value)
        );
    }

    /**
     * Fetch from Redis and unserialize.
     * Distinguishes a stored false from corrupt data.
     */
    private function getRedis(string $prefixedKey): mixed
    {
        if ($this->client === null) {
            return false;
        }

        $data = $this->client->get($prefixedKey);

        if ($data === false) {
            return false;
        }

        $value = @unserialize((string) $data);

        // Distinguish false stored on purpose from corrupt data
        return $value === false && (string) $data !== serialize(false)
            ? false
            : $value;
    }

    /**
     * Store a value in Memcached with TTL (seconds).
     */
    private function setMemcached(
        string $prefixedKey,
        mixed $value,
        int $expire
    ): bool {
        if ($this->client === null) {
            return false;
        }

        return (bool) $this->client->set(
            $prefixedKey,
            $value,
            $expire
        );
    }

    /**
     * Fetch from Memcached; return false when the key is missing.
     */
    private function getMemcached(string $prefixedKey): mixed
    {
        if ($this->client === null) {
            return false;
        }

        $data = $this->client->get($prefixedKey);

        return $this->client->getResultCode() === \Memcached::RES_SUCCESS
            ? $data
            : false;
    }

    // =========================================================================
    // 4. Disk backend
    // =========================================================================

    /**
     * Store a disk cache entry.
     *
     * Uses an atomic temporary-file rename to prevent partially
     * written cache files.
     */
    private function setDisk(
        string $key,
        mixed $value,
        int $expire
    ): bool {
        $filePath = $this->getDiskPath($key);

        $payload = [
            'expires_at' => time() + $expire,
            'payload'    => $value,
        ];

        // Write to a temp file then rename
        $tmpFile = @tempnam($this->cacheDir, 'c_');

        if ($tmpFile === false) {
            return false;
        }

        $written = @file_put_contents(
            $tmpFile,
            serialize($payload),
            LOCK_EX
        );

        if ($written === false) {
            @unlink($tmpFile);

            return false;
        }

        if (!@rename($tmpFile, $filePath)) {
            @unlink($tmpFile);

            return false;
        }

        return true;
    }

    /**
     * Fetch a disk cache entry.
     *
     * Expired and corrupt files are deleted immediately.
     */
    private function getDisk(string $key): mixed
    {
        $filePath = $this->getDiskPath($key);

        if (!is_file($filePath) || !is_readable($filePath)) {
            return false;
        }

        $content = @file_get_contents($filePath);

        if ($content === false || $content === '') {
            $this->deleteDisk($key);

            return false;
        }

        $data = @unserialize($content);

        if (
            !is_array($data) ||
            !array_key_exists('expires_at', $data) ||
            !is_numeric($data['expires_at']) ||
            !array_key_exists('payload', $data)
        ) {
            $this->deleteDisk($key);

            return false;
        }

        // Expired — clean up and treat as miss
        if (time() >= (int) $data['expires_at']) {
            $this->deleteDisk($key);

            return false;
        }

        return $data['payload'];
    }

    /**
     * Delete a disk cache entry.
     */
    private function deleteDisk(string $key): bool
    {
        $filePath = $this->getDiskPath($key);

        return is_file($filePath)
            ? @unlink($filePath)
            : true;
    }

    /**
     * Safe disk path (hashed key — no path traversal).
     */
    private function getDiskPath(string $key): string
    {
        $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $key);

        return $this->cacheDir
            . DIRECTORY_SEPARATOR
            . $this->prefix
            . $safeKey
            . '.cache';
    }
}