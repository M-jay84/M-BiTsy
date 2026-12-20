<?php

declare(strict_types=1);

namespace Backend\Libs;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * IP helpers: resolve client IP, validate public addresses, proxy/VPN hints,
 * account limits.
 *
 * Notes
 * -----
 * - getIP() prefers Cloudflare, then common proxy headers, then REMOTE_ADDR.
 * - validIP() requires a public address (no private / reserved ranges).
 * - Proxy/VPN detection from headers alone is heuristic only
 *   (false positives possible behind legitimate reverse proxies).
 *   Prefer Cloudflare / edge signals when available.
 */
class Ip
{
    // =========================================================================
    // 1. Resolve client IP
    // =========================================================================

    /**
     * Resolve the visitor IP address.
     *
     * Order:
     *   1. HTTP_CF_CONNECTING_IP (Cloudflare)
     *   2. Common forwarded-for headers (first public IP in the chain)
     *   3. REMOTE_ADDR
     */
    public static function getIP(): string
    {
        // Cloudflare edge — most reliable when present.
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $cf = trim((string) $_SERVER['HTTP_CF_CONNECTING_IP']);

            // Accept CF IP even if private in local/dev setups when format is valid.
            if (self::isValidAnyIp($cf)) {
                return $cf;
            }
        }

        $headers = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
        ];

        foreach ($headers as $header) {
            if (empty($_SERVER[$header])) {
                continue;
            }

            // X-Forwarded-For may be a comma-separated chain — take the first public IP.
            foreach (explode(',', (string) $_SERVER[$header]) as $ip) {
                $ip = trim($ip);

                if (self::validIP($ip)) {
                    return $ip;
                }
            }
        }

        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

        return self::isValidAnyIp($remote) ? $remote : '127.0.0.1';
    }

    // =========================================================================
    // 2. Validation
    // =========================================================================

    /**
     * Whether the value is a public IP (IPv4 or IPv6).
     * Private and reserved ranges are rejected.
     */
    public static function validIP(string $ip): bool
    {
        $ip = trim($ip);

        if ($ip === '') {
            return false;
        }

        $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;

        return filter_var($ip, FILTER_VALIDATE_IP, $flags) !== false;
    }

    /**
     * Whether the value is any valid IP (including private / loopback).
     */
    public static function isValidAnyIp(string $ip): bool
    {
        $ip = trim($ip);

        if ($ip === '') {
            return false;
        }

        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    // =========================================================================
    // 3. Proxy / VPN heuristic
    // =========================================================================

    /**
     * Heuristic: request arrived via a proxy / forwarded header chain.
     *
     * Warning: legitimate reverse proxies (nginx, Cloudflare, load balancers)
     * also set these headers. Use as a soft signal, not a hard ban rule.
     */
    public static function isUsingProxyOrVpn(): bool
    {
        if (
            !empty($_SERVER['HTTP_CF_VISITOR'])
            && str_contains((string) $_SERVER['HTTP_CF_VISITOR'], 'proxy')
        ) {
            return true;
        }

        $proxyHeaders = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'HTTP_VIA',
            'HTTP_X_PROXY_ID',
        ];

        foreach ($proxyHeaders as $header) {
            if (!empty($_SERVER[$header])) {
                return true;
            }
        }

        return false;
    }

    // =========================================================================
    // 4. Account limit per IP
    // =========================================================================

    /**
     * Enforce maximum concurrent accounts per IP (CONFIG['ACCOUNTMAX']).
     *
     * Redirects with a warning when the limit is reached.
     */
    public static function checkIP(): void
    {
        $max = (int) (CONFIG['ACCOUNTMAX'] ?? 0);

        if ($max < 1) {
            return;
        }

        $ip    = self::getIP();
        $count = (int) DB::run(
            'SELECT COUNT(id) FROM `users` WHERE ip = ?',
            [$ip]
        )->fetchColumn();

        if ($count >= $max) {
            $msg = __('IP already used');

            if (function_exists('redirect')) {
                redirect('authorise/login', $msg, 'info');
            }

            // Last resort when redirect() is not available yet.
            if (!headers_sent()) {
                header('Location: /authorise/login', true, 302);
            }

            exit;
        }
    }
}