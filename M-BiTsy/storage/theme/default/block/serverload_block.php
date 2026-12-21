<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Sidebar: OS / load / RAM / uptime.
 *
 * Windows: WMIC for memory; OS name from PHP_OS.
 * Linux:   /proc/version, /proc/meminfo, and the `uptime` command.
 *
 * Guests on MEMBERSONLY sites are skipped.
 * Values that cannot be read show as "--".
 */

use Backend\Libs\Auth;

if (!Auth::check() && !empty(CONFIG['MEMBERSONLY'])) {
    return;
}

block_begin(__('Server Load'));

$up = $loadnow = $load5 = $load15 = $operatingsystem = '--';
$usersOnline = 'NA';
$memused = $memtotal = '--';

// -------------------------------------------------------------------------
// Windows path (WMIC)
// -------------------------------------------------------------------------
if (str_starts_with(strtoupper(PHP_OS), 'WIN')) {
    $outputTotal = $outputFree = [];

    // Only try exec if it is available
    if (function_exists('exec')
        && !in_array('exec', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true)
    ) {
        @exec('wmic ComputerSystem get TotalPhysicalMemory', $outputTotal);
        @exec('wmic OS get FreePhysicalMemory', $outputFree);
    }

    $memoryTotal = 0.0;
    $memoryFree  = 0.0;

    foreach ($outputTotal as $line) {
        $line = trim((string) $line);
        if (preg_match('/^[0-9]+$/', $line)) {
            $memoryTotal = (float) $line; // bytes
            break;
        }
    }

    foreach ($outputFree as $line) {
        $line = trim((string) $line);
        if (preg_match('/^[0-9]+$/', $line)) {
            $memoryFree = (float) $line * 1024; // KB → bytes
            break;
        }
    }

    $memtotal        = mksize((int) $memoryTotal);
    $memused         = mksize((int) max(0, $memoryTotal - $memoryFree));
    $operatingsystem = PHP_OS;

// -------------------------------------------------------------------------
// Linux / Unix path
// -------------------------------------------------------------------------
} else {
    // Load averages via pure PHP (no exec needed)
    // Equivalent to the three numbers from the `uptime` command
    if (function_exists('sys_getloadavg')) {
        $loads = @sys_getloadavg();
        if (is_array($loads) && count($loads) >= 3) {
            $loadnow = number_format((float) $loads[0], 2);
            $load5   = number_format((float) $loads[1], 2);
            $load15  = number_format((float) $loads[2], 2);
        }
    }

    // Uptime from /proc/uptime (seconds → human readable)
    // "… up 3 days,  2:15,  4 users,  load average: 0.10, 0.05, 0.01"
    $uptimeRaw = @file_get_contents('/proc/uptime');
    if ($uptimeRaw !== false) {
        $seconds = (int) floatval(explode(' ', $uptimeRaw)[0]);
        $days    = intdiv($seconds, 86400);
        $hours   = intdiv($seconds % 86400, 3600);
        $mins    = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = $days . ' day' . ($days > 1 ? 's' : '');
        }
        if ($hours > 0) {
            $parts[] = $hours . 'h';
        }
        if ($mins > 0 || empty($parts)) {
            $parts[] = $mins . 'm';
        }
        $up = implode(', ', $parts);
    }

    // Users online – hard without exec, leave as NA
    $usersOnline = 'NA';

    // Fallback: try the classic uptime command only if exec is available
    if ($up === '--'
        && function_exists('exec')
        && !in_array('exec', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true)
    ) {
        $reguptime = (string) (@exec('uptime') ?: '');

        if (
            $reguptime !== ''
            && preg_match('/up (.*), *(\d+) (users?), .*: (.*), (.*), (.*)/', $reguptime, $uptime)
        ) {
            $up          = (string) preg_replace('/(\d\d):(\d\d)/', '\1h\2m', $uptime[1]);
            $usersOnline = $uptime[2];
            $loadnow     = trim($uptime[4]);
            $load5       = trim($uptime[5]);
            $load15      = trim($uptime[6]);
        }
    }

    // Distro + kernel from /proc/version and optional lsb-release.
    $temp = (string) (@file_get_contents('/proc/version') ?: '');

    if ($temp !== '') {
        $osarray = explode(' ', $temp);
        $distro  = 'Unknown Distro';

        if (is_file('/etc/lsb-release')) {
            $lsb = (string) file_get_contents('/etc/lsb-release');
            if (preg_match('/DISTRIB_DESCRIPTION="(.*)"/', $lsb, $m)) {
                $distro = $m[1];
            }
        } elseif (is_file('/etc/os-release')) {
            // Modern fallback
            $osr = (string) file_get_contents('/etc/os-release');
            if (preg_match('/PRETTY_NAME="(.*)"/', $osr, $m)) {
                $distro = $m[1];
            }
        }

        $operatingsystem = $distro . ' (' . ($osarray[0] ?? '') . ' ' . ($osarray[2] ?? '') . ')';
    }

    // RAM: Total − (Free + Buffers + Cached) ≈ used by applications.
    $meminfo = (string) (@file_get_contents('/proc/meminfo') ?: '');

    if (preg_match('/^MemTotal:\s*(\d+) kB/m', $meminfo, $m)) {
        $total = (int) $m[1] * 1024;
        preg_match('/^MemFree:\s*(\d+) kB/m', $meminfo, $mf);
        preg_match('/^Buffers:\s*(\d+) kB/m', $meminfo, $mb);
        preg_match('/^Cached:\s*(\d+) kB/m', $meminfo, $mc);

        $free = (
            (int) ($mf[1] ?? 0)
            + (int) ($mb[1] ?? 0)
            + (int) ($mc[1] ?? 0)
        ) * 1024;

        $memused  = mksize($total - $free);
        $memtotal = mksize($total);
    }
}
?>
<ul class="list-unstyled">
    <li><?= e(__('Current Users')) ?>: <strong><?= e((string) $usersOnline) ?></strong></li>
    <li><?= e(__('Current Load')) ?>: <strong><?= e((string) $loadnow) ?></strong></li>
    <li><?= e(__('Load 5 Mins Ago')) ?>: <strong><?= e((string) $load5) ?></strong></li>
    <li><?= e(__('Load 15 Mins Ago')) ?>: <strong><?= e((string) $load15) ?></strong></li>
    <li><?= e(__('OS')) ?>: <strong><?= e((string) $operatingsystem) ?></strong></li>
    <li><?= e(__('RAM')) ?>: <strong>Used: <?= e((string) $memused) ?> / Total: <?= e((string) $memtotal) ?></strong></li>
    <li><?= e(__('Uptime')) ?>: <strong><?= e((string) $up) ?></strong></li>
</ul>
<?php
block_end();