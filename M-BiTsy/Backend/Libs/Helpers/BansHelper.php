<?php

declare(strict_types=1);

namespace Backend\Libs\Helpers;

use Backend\Libs\DB;
use PDO;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Ban checking.
 *
 * Supports:
 *   - Exact IP addresses
 *   - CIDR ranges (e.g. 192.168.0.0/24)
 *   - Explicit start/end IP ranges
 *   - Usernames (case-insensitive)
 *   - Email addresses and email domains (including subdomains)
 */
class BansHelper
{
    // =========================================================================
    // 1. IP bans
    // =========================================================================

    /**
     * Check whether an IP address is banned.
     *
     * Order: exact match → CIDR ranges → start/end ranges.
     */
    public static function isIpBanned(string $ip): bool
    {
        $ip       = trim($ip);
        $binaryIp = @inet_pton($ip);

        // Invalid IP format — treat as not banned (caller may still reject it).
        if ($binaryIp === false) {
            return false;
        }

        // Exact IP match.
        $result = DB::run(
            "SELECT 1 FROM bans
             WHERE type = 'ip' AND first = ?
             LIMIT 1",
            [$ip]
        )->fetchColumn();

        if ($result !== false) {
            return true;
        }

        // Load CIDR and explicit start/end ranges.
        $ranges = DB::run(
            "SELECT first, last FROM bans
             WHERE type = 'ip'
             AND (last IS NOT NULL OR first LIKE '%/%')"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($ranges as $range) {
            $first = (string) ($range['first'] ?? '');
            $last  = $range['last'] ?? null;

            // ---- CIDR range (e.g. 10.0.0.0/8) ----
            if ($last === null && str_contains($first, '/')) {
                [$network, $prefix] = array_pad(
                    explode('/', $first, 2),
                    2,
                    ''
                );

                $binaryNetwork = @inet_pton($network);

                // Family mismatch (IPv4 vs IPv6) or bad network → skip.
                if ($binaryNetwork === false || strlen($binaryNetwork) !== strlen($binaryIp)) {
                    continue;
                }

                $maxBits = strlen($binaryIp) * 8;

                if (!ctype_digit($prefix) || (int) $prefix > $maxBits) {
                    continue;
                }

                $bits      = (int) $prefix;
                $bytes     = intdiv($bits, 8);
                $remaining = $bits % 8;

                // Compare full matching bytes.
                if (substr($binaryIp, 0, $bytes) !== substr($binaryNetwork, 0, $bytes)) {
                    continue;
                }

                // Compare remaining bits in the next byte.
                if ($remaining > 0) {
                    $mask = (0xFF << (8 - $remaining)) & 0xFF;

                    if (
                        (ord($binaryIp[$bytes]) & $mask) !==
                        (ord($binaryNetwork[$bytes]) & $mask)
                    ) {
                        continue;
                    }
                }

                return true;
            }

            // ---- Explicit start / end range ----
            if ($last !== null) {
                $binaryFirst = @inet_pton($first);
                $binaryLast  = @inet_pton((string) $last);

                if (
                    $binaryFirst === false
                    || $binaryLast === false
                    || strlen($binaryFirst) !== strlen($binaryIp)
                    || strlen($binaryLast) !== strlen($binaryIp)
                ) {
                    continue;
                }

                // Binary string compare works for both IPv4 and IPv6.
                if (
                    strcmp($binaryIp, $binaryFirst) >= 0
                    && strcmp($binaryIp, $binaryLast) <= 0
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    // =========================================================================
    // 2. Username bans
    // =========================================================================

    /**
     * Check whether a username is banned (case-insensitive).
     */
    public static function isUsernameBanned(string $username): bool
    {
        $username = trim($username);

        if ($username === '') {
            return false;
        }

        return (bool) DB::run(
            "SELECT 1 FROM bans
             WHERE type = 'username'
             AND LOWER(first) = LOWER(?)
             LIMIT 1",
            [$username]
        )->fetchColumn();
    }

    // =========================================================================
    // 3. Email / domain bans
    // =========================================================================

    /**
     * Check whether an email address or its domain is banned.
     *
     * Domain bans also match subdomains (e.g. ban "example.com" matches
     * "mail.example.com").
     */
    public static function isEmailBanned(string $email): bool
    {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // Exact email address.
        $result = DB::run(
            "SELECT 1 FROM bans
             WHERE type = 'email'
             AND LOWER(first) = ?
             LIMIT 1",
            [$email]
        )->fetchColumn();

        if ($result !== false) {
            return true;
        }

        // Domain part after @.
        $parts       = explode('@', $email);
        $emailDomain = end($parts);

        $domains = DB::run(
            "SELECT first FROM bans WHERE type = 'domain'"
        )->fetchAll(PDO::FETCH_COLUMN);

        foreach ($domains as $domain) {
            $domain = strtolower(ltrim(trim((string) $domain), '@'));

            if ($domain === '') {
                continue;
            }

            // Exact domain or subdomain of a banned domain.
            if (
                $emailDomain === $domain
                || str_ends_with($emailDomain, '.' . $domain)
            ) {
                return true;
            }
        }

        return false;
    }
}