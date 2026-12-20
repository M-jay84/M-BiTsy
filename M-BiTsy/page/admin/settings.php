<?php

declare(strict_types=1);

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Website settings editor (Administrator only).
 *
 * Loads settings from the database, groups them into sections,
 * and allows save-all or per-setting reset to defaults.
 * Rebuilds the settings cache after any successful write.
 */

use Backend\Libs\Auth;
use Backend\Libs\DB;

defined('RUNAPP') or exit('No direct access');

// ------------------------------------------------------------------
// Access control
// ------------------------------------------------------------------
$admin = Auth::user();

if (!$admin || !$admin->isStaff || $admin->level !== 'Administrator') {
    redirect('home', 'Only Administrator Allowed', 'info');
}

// ------------------------------------------------------------------
// Paths & configuration
// ------------------------------------------------------------------
$defaultsFile = BASEROOT . '/Backend/config/defaults.php';
$cacheFile    = BASEROOT . '/Backend/config/cache.php';

$secretSettings = [
    'SITE_SECRET',
    'CAPTCHA_KEY',
    'CAPTCHA_SECRET',
    '_TMDBAPIKEY',
    '_OMDBAPIKEY',
    '_RAWGAPIKEY',
    'mail_smtp_pass',
];

// ------------------------------------------------------------------
// Load defaults once (used by reset + optional UI checks)
// ------------------------------------------------------------------
$defaults = [];
try {
    if (is_file($defaultsFile)) {
        $defaults = DB::loadDefaultSettings($defaultsFile);
    }
} catch (Throwable $e) {
    error_log_throwable($e);
    // Continue without defaults – reset buttons will simply not appear
}

// ------------------------------------------------------------------
// Reset a single setting to its default
// ------------------------------------------------------------------
if (is_post() && isset($_POST['reset_setting'])) {
    csrf_verify() || redirect('admin/settings', __('Invalid Request'), 'info');

    $name = (string) ($_POST['reset_setting'] ?? '');

    try {
        if ($defaults === [] || !array_key_exists($name, $defaults)) {
            throw new RuntimeException("No default value defined for {$name}");
        }

        $row = DB::run(
            'SELECT type FROM settings WHERE name = ?',
            [$name]
        )->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new RuntimeException("Setting {$name} does not exist in the database");
        }

        $type  = (string) $row['type'];
        $value = DB::valueToStorage($defaults[$name], $type);

        DB::run(
            'UPDATE settings SET value = ? WHERE name = ?',
            [$value, $name]
        );

        DB::rebuildSettingsCache($cacheFile);

        redirect(
            'admin/settings',
            __('Setting “%s” has been reset to its default value.', $name),
            'success'
        );
    } catch (Throwable $e) {
        error_log_throwable($e);
        redirect('admin/settings', $e->getMessage(), 'info');
    }
}

// ------------------------------------------------------------------
// Sections + metadata (description + used_in in one place)
// ------------------------------------------------------------------
$sections = [
    'Core Site' => [
        'SITENAME' => [
            'description' => 'The website name displayed throughout the site.',
            'used_in'     => 'everywhere',
        ],
        'SITEEMAIL' => [
            'description' => 'Main site contact / from email address.',
            'used_in'     => 'everywhere (mail, signup, contact)',
        ],
        'SITE_SECRET' => [
            'description' => 'Private 32-character secret used for Auth remember-me cookie and related crypto. Changing it invalidates existing remember-me sessions.',
            'used_in'     => 'Auth',
        ],
        'SITE_ONLINE' => [
            'description' => 'When disabled, the site runs in offline/maintenance mode.',
            'used_in'     => 'Auth',
        ],
        'OFFLINEMSG' => [
            'description' => 'Message shown to visitors while the site is offline.',
            'used_in'     => 'Auth',
        ],
        'CHARSET' => [
            'description' => 'Character encoding used when displaying content.',
            'used_in'     => 'display / templates',
        ],
        'DEFAULTLANG' => [
            'description' => 'Default language for guests and new sessions.',
            'used_in'     => 'Auth, language_functions',
        ],
        'DEFAULTTHEME' => [
            'description' => 'Default theme folder under storage/theme/.',
            'used_in'     => 'style_function, Auth',
        ],
    ],

    'Tracker / Announce' => [
        'ALLOWEXTERNAL' => [
            'description' => 'Allow external torrents to be uploaded and viewed.',
            'used_in'     => 'upload, browse, torrent view',
        ],
        'PEER_LIMIT' => [
            'description' => 'Maximum number of peers returned to the client in announce responses.',
            'used_in'     => 'announce',
        ],
        'ANNOUNCEINTERVAL' => [
            'description' => 'Announce interval in seconds (e.g. 600 = 10 minutes). Cleanup often uses a related interval.',
            'used_in'     => 'announce, cleanup',
        ],
    ],

    'Membership / Access' => [
        'REQUESTSON' => [
            'description' => 'Allow users to create torrent requests.',
            'used_in'     => 'requests',
        ],
        'MEMBERSONLY' => [
            'description' => 'Restrict selected areas so guests cannot access them.',
            'used_in'     => 'Auth / route guards',
        ],
        'MEMBERSONLY_REDIRECT' => [
            'description' => 'Force guests to the login page when member-only rules apply.',
            'used_in'     => 'Auth',
        ],
        'MEMBERSONLY_WAIT' => [
            'description' => 'Apply download wait rules to guests / non-privileged users.',
            'used_in'     => 'tableHelper / download wait',
        ],
        'UPLOADERSONLY' => [
            'description' => 'Only allow users in the uploader group (or above) to upload.',
            'used_in'     => 'upload',
        ],
        'INVITEONLY' => [
            'description' => 'Registration only accepted via invite code.',
            'used_in'     => 'signup',
        ],
        'ENABLEINVITES' => [
            'description' => 'Allow members to send invites.',
            'used_in'     => 'invite system',
        ],
        'CONFIRMEMAIL' => [
            'description' => 'Require email confirmation before the account is usable.',
            'used_in'     => 'signup',
        ],
        'ACONFIRM' => [
            'description' => 'Require an administrator to confirm the account before activation.',
            'used_in'     => 'signup',
        ],
        'ACCOUNTMAX' => [
            'description' => 'Maximum accounts allowed per IP (where enforced).',
            'used_in'     => 'IP class / signup',
        ],
        'MAXUSERS' => [
            'description' => 'Hard limit on total registered users.',
            'used_in'     => 'signup, invite',
        ],
        'MAXUSERSINVITE' => [
            'description' => 'User limit applied on the invite registration path.',
            'used_in'     => 'invite signup',
        ],
        'SIGNUPTIMEOUT' => [
            'description' => 'Seconds after which unfinished signup accounts are removed by cleanup.',
            'used_in'     => 'cleanup',
        ],
        'WELCOMEPM_MSG' => [
            'description' => 'Private message body sent to new users on successful signup.',
            'used_in'     => 'signup',
        ],
    ],

    'Security' => [
        'CAPTCHA_ON' => [
            'description' => 'Enable Cloudflare Turnstile CAPTCHA (requires a Cloudflare account and keys).',
            'used_in'     => 'helper_functions, signup/login forms',
        ],
        'CAPTCHA_KEY' => [
            'description' => 'Turnstile site key. Leave blank if CAPTCHA is off.',
            'used_in'     => 'helper_functions',
        ],
        'CAPTCHA_SECRET' => [
            'description' => 'Turnstile secret key. Leave blank if CAPTCHA is off.',
            'used_in'     => 'helper_functions',
        ],
        'CSRF_Token' => [
            'description' => 'Enable CSRF token validation on forms.',
            'used_in'     => 'helper_functions',
        ],
        'IPCHECK' => [
            'description' => 'Force additional IP checks during signup.',
            'used_in'     => 'signup',
        ],
    ],

    'Uploads / Images' => [
        'ANONYMOUSUPLOAD' => [
            'description' => 'Allow uploaders to hide their name on the torrent.',
            'used_in'     => 'upload',
        ],
        'UPLOADRULES' => [
            'description' => 'HTML rules text shown on the upload page.',
            'used_in'     => 'upload',
        ],
        'IMAGEMAXFILESIZE' => [
            'description' => 'Maximum image upload size in bytes.',
            'used_in'     => 'image upload',
        ],
        'ALLOWEDIMAGETYPES' => [
            'description' => 'JSON map of allowed image MIME types to file extensions.',
            'used_in'     => 'image upload',
        ],
    ],

    'Browse / UI' => [
        'ISURL' => [
            'description' => 'Routes where sidebars may be hidden and guest view is allowed under forced-login rules.',
            'used_in'     => 'Auth / layout',
        ],
        'TORRENTTABLE_COLUMNS' => [
            'description' => 'Comma-separated columns shown on torrent tables. See defaults comment for available keys.',
            'used_in'     => 'tableHelper',
        ],
        'FORUMS' => [
            'description' => 'Enable the forum system.',
            'used_in'     => 'forums',
        ],
        'FORUMS_GUESTREAD' => [
            'description' => 'Allow guests to read forum topics.',
            'used_in'     => 'forums',
        ],
        'FORUMONINDEX' => [
            'description' => 'Show forum block on the index.',
            'used_in'     => 'index',
        ],
        'LATESTFORUMPOSTONINDEX' => [
            'description' => 'Show latest forum posts on the index.',
            'used_in'     => 'index',
        ],
        'SHOUTBOX' => [
            'description' => 'Enable the shoutbox.',
            'used_in'     => 'shoutbox / index',
        ],
        'NEWSON' => [
            'description' => 'Show news on the index.',
            'used_in'     => 'index',
        ],
        'DISCLAIMERON' => [
            'description' => 'Show the site disclaimer in the footer.',
            'used_in'     => 'language / footer',
        ],
        'YOU_TUBE' => [
            'description' => 'Allow YouTube videos on upload and torrent view.',
            'used_in'     => 'upload, torrent view',
        ],
        'FORCETHANKS' => [
            'description' => 'Require a thank before download is allowed.',
            'used_in'     => 'download / torrent view',
        ],
        'ALLOWLIKES' => [
            'description' => 'Enable likes and thanks.',
            'used_in'     => 'torrent view, likes',
        ],
    ],

    'External APIs' => [
        '_TMDBAPIKEY' => [
            'description' => 'The Movie Database API key. Leave blank if unused.',
            'used_in'     => 'TMDB helper',
        ],
        '_TMDBLANG' => [
            'description' => 'Language code for TMDB requests (e.g. en-US).',
            'used_in'     => 'TMDB helper',
        ],
        '_TMDBswitch' => [
            'description' => 'Master switch for the TMDB integration.',
            'used_in'     => 'TMDB helper',
        ],
        '_OMDBAPIKEY' => [
            'description' => 'OMDb API key. Leave blank if unused.',
            'used_in'     => 'OMDb helper',
        ],
        '_RAWGAPIKEY' => [
            'description' => 'RAWG API key. Leave blank if unused.',
            'used_in'     => 'RAWG helper',
        ],
    ],

    'Freeleech / Bonus' => [
        'FREELEECHGBON' => [
            'description' => 'Enable freeleech awarded by downloaded GB threshold on cleanup.',
            'used_in'     => 'cleanup',
        ],
        'FREELEECHGB' => [
            'description' => 'Byte threshold for freeleech GB feature (e.g. 8589934592 = 8 GiB).',
            'used_in'     => 'cleanup',
        ],
        'CURRENCYSYMBOL' => [
            'description' => 'Currency symbol used for donations and related UI.',
            'used_in'     => 'donations / economy UI',
        ],
        'BONUSPERTIME' => [
            'description' => 'Bonus points awarded per cleanup time unit.',
            'used_in'     => 'cleanup',
        ],
        'ADDBONUS' => [
            'description' => 'Seconds (or related interval) used when applying time-based bonus.',
            'used_in'     => 'cleanup',
        ],
    ],

    'Ratio Wait Rules' => [
        'CLASS_WAIT' => [
            'description' => 'Minimum class/group level before wait rules apply (or base wait switch).',
            'used_in'     => 'tableHelper',
        ],
        'GIGSA' => [
            'description' => 'Downloaded GiB threshold for wait band A.',
            'used_in'     => 'tableHelper',
        ],
        'RATIOA' => [
            'description' => 'Required ratio for band A.',
            'used_in'     => 'tableHelper',
        ],
        'A_WAIT' => [
            'description' => 'Wait hours for band A.',
            'used_in'     => 'tableHelper',
        ],
        'GIGSB' => [
            'description' => 'Downloaded GiB threshold for wait band B.',
            'used_in'     => 'tableHelper',
        ],
        'RATIOB' => [
            'description' => 'Required ratio for band B.',
            'used_in'     => 'tableHelper',
        ],
        'B_WAIT' => [
            'description' => 'Wait hours for band B.',
            'used_in'     => 'tableHelper',
        ],
        'GIGSC' => [
            'description' => 'Downloaded GiB threshold for wait band C.',
            'used_in'     => 'tableHelper',
        ],
        'RATIOC' => [
            'description' => 'Required ratio for band C.',
            'used_in'     => 'tableHelper',
        ],
        'C_WAIT' => [
            'description' => 'Wait hours for band C.',
            'used_in'     => 'tableHelper',
        ],
        'GIGSD' => [
            'description' => 'Downloaded GiB threshold for wait band D.',
            'used_in'     => 'tableHelper',
        ],
        'RATIOD' => [
            'description' => 'Required ratio for band D.',
            'used_in'     => 'tableHelper',
        ],
        'D_WAIT' => [
            'description' => 'Wait hours for band D.',
            'used_in'     => 'tableHelper',
        ],
    ],

    'Ratio Warnings' => [
        'RATIOENABLE' => [
            'description' => 'Master switch for ratio display in the UI.',
            'used_in'     => 'profile, tables, ratio systems',
        ],
        'RATIOWARNENABLE' => [
            'description' => 'Master switch for automatic poor-ratio warnings.',
            'used_in'     => 'cleanup / warning system',
        ],
        'RATIOWARNMINRATIO' => [
            'description' => 'Warn when overall ratio is below this value (e.g. 0.4).',
            'used_in'     => 'ratio warning',
        ],
        'RATIOWARN_MINGIGS' => [
            'description' => 'Only issue ratio warnings after this many GiB downloaded.',
            'used_in'     => 'ratio warning',
        ],
        'RATIOWARN_DAYSTOWARN' => [
            'description' => 'Length of a poor-ratio warning in days.',
            'used_in'     => 'ratio warning',
        ],
        'RATIOWARN_EXCLUDED' => [
            'description' => 'JSON array of group/class IDs that never receive ratio warnings.',
            'used_in'     => 'ratio warning',
        ],
        'RATIOWARN_STOP_DL' => [
            'description' => 'Also set downloadbanned while a poor-ratio warning is active.',
            'used_in'     => 'ratio warning',
        ],
    ],

    'Hit & Run' => [
        'HNR_ENABLED' => [
            'description' => 'Master switch for the Hit & Run system.',
            'used_in'     => 'HnR / cleanup / snatched',
        ],
        'HNR_SEEDTIME' => [
            'description' => 'Required seed time in seconds after a completed download (172800 = 48 hours).',
            'used_in'     => 'HnR',
        ],
        'HNR_MIN_RATIO' => [
            'description' => 'Optional per-torrent minimum ratio to avoid/clear HnR. 0 = ignore ratio.',
            'used_in'     => 'HnR',
        ],
        'HNR_GRACE_HOURS' => [
            'description' => 'Hours after last seed activity before a low seed-time snatch is marked HnR.',
            'used_in'     => 'HnR',
        ],
        'HNR_WARN_DAYS' => [
            'description' => 'Days an HnR stays pending before hitrunwarn becomes yes.',
            'used_in'     => 'HnR',
        ],
        'HNR_WARN' => [
            'description' => 'Active HnR count that issues a warning (type = HnR).',
            'used_in'     => 'HnR / warning ladder',
        ],
        'HNR_STOP_DL' => [
            'description' => 'Active HnR count that sets downloadbanned.',
            'used_in'     => 'HnR / warning ladder',
        ],
        'HNR_BAN' => [
            'description' => 'Active HnR count that disables the account.',
            'used_in'     => 'HnR / warning ladder',
        ],
    ],

    'Warning Ladder' => [
        'WARN_DLBAN_COUNT' => [
            'description' => '≥ this many active warnings (any type) → downloadbanned = yes.',
            'used_in'     => 'global warning system',
        ],
        'WARN_BAN_COUNT' => [
            'description' => '≥ this many active warnings (any type) → account disabled (enabled = no).',
            'used_in'     => 'global warning system',
        ],
    ],

    'Cache / Cleanup' => [
        'CACHE_TYPE' => [
            'description' => 'Cache backend: disk or memcache.',
            'used_in'     => 'cache layer',
        ],
        'MEMCACHE_HOST' => [
            'description' => 'Memcached host (when CACHE_TYPE = memcache).',
            'used_in'     => 'cache layer',
        ],
        'MEMCACHE_PORT' => [
            'description' => 'Memcached port.',
            'used_in'     => 'cache layer',
        ],
        'AUTOCLEANINTERVAL' => [
            'description' => 'Seconds between automatic cleanup runs.',
            'used_in'     => 'cleanup',
        ],
        'MAXDEADTORRENTTIMEOUT' => [
            'description' => 'Seconds before a torrent with no peers is treated as dead.',
            'used_in'     => 'cleanup / peer management',
        ],
        'LOGCLEAN' => [
            'description' => 'Days to keep logs before cleanup removes them.',
            'used_in'     => 'cleanup',
        ],
    ],

    'Mail' => [
        'mail_type' => [
            'description' => 'Mail transport: php or smtp.',
            'used_in'     => 'mailer',
        ],
        'mail_smtp_host' => [
            'description' => 'SMTP hostname.',
            'used_in'     => 'mailer',
        ],
        'mail_smtp_port' => [
            'description' => 'SMTP port.',
            'used_in'     => 'mailer',
        ],
        'mail_smtp_ssl' => [
            'description' => 'Use SSL/TLS for SMTP.',
            'used_in'     => 'mailer',
        ],
        'mail_smtp_auth' => [
            'description' => 'Enable SMTP authentication.',
            'used_in'     => 'mailer',
        ],
        'mail_smtp_user' => [
            'description' => 'SMTP username.',
            'used_in'     => 'mailer',
        ],
        'mail_smtp_pass' => [
            'description' => 'SMTP password. Leave blank in the form to keep the existing value.',
            'used_in'     => 'mailer',
        ],
    ],
];

// ------------------------------------------------------------------
// Helper: normalise submitted value according to type
// ------------------------------------------------------------------
function normaliseSettingValue(string $name, string $type, mixed $input, array $secretSettings): ?string
{
    // Blank secret fields → keep existing value
    if (in_array($name, $secretSettings, true) && trim((string) $input) === '') {
        return null;
    }

    switch ($type) {
        case 'bool':
            return (isset($input) && (string) $input === '1') ? '1' : '0';

        case 'int':
            $validated = filter_var($input, FILTER_VALIDATE_INT);
            if ($validated === false) {
                throw new RuntimeException("Invalid integer value for {$name}");
            }
            return (string) $validated;

        case 'float':
            if (!is_numeric($input) || !is_finite((float) $input)) {
                throw new RuntimeException("Invalid decimal value for {$name}");
            }
            return (string) $input;

        case 'array':
            if (!is_string($input)) {
                throw new RuntimeException("Invalid JSON value for {$name}");
            }
            try {
                $decoded = json_decode($input, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                throw new RuntimeException("Invalid JSON for {$name}: " . $e->getMessage());
            }
            if (!is_array($decoded)) {
                throw new RuntimeException("JSON for {$name} must be an array or object");
            }
            return json_encode(
                $decoded,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );

        case 'string':
        default:
            $value = (string) $input;

            if ($name === 'SITE_SECRET' && strlen($value) !== 32) {
                throw new RuntimeException('SITE_SECRET must be exactly 32 characters.');
            }

            return $value;
    }
}

// ------------------------------------------------------------------
// Handle form submission (save all settings)
// ------------------------------------------------------------------
if (is_post() && !isset($_POST['reset_setting'])) {
    csrf_verify() || redirect('admin/settings', __('Invalid Request'), 'info');

    try {
        $rows = DB::run('SELECT name, value, type FROM settings')->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) {
            throw new RuntimeException('No settings were found.');
        }

        $submitted = $_POST['settings'] ?? [];
        if (!is_array($submitted)) {
            throw new RuntimeException('Invalid settings data.');
        }

        DB::beginTransaction();

        foreach ($rows as $row) {
            $name = (string) $row['name'];
            $type = (string) $row['type'];

            // Only process settings that appear in the form (or bools)
            if (!array_key_exists($name, $submitted) && $type !== 'bool') {
                continue;
            }

            $input = $submitted[$name] ?? null;

            // Reject unexpected array/object input for scalar fields
            if ($type !== 'array' && !is_scalar($input) && $input !== null) {
                throw new RuntimeException("Invalid value supplied for {$name}");
            }

            $value = normaliseSettingValue($name, $type, $input, $secretSettings);

            if ($value === null) {
                continue; // keep existing secret
            }

            DB::run(
                'UPDATE settings SET value = ? WHERE name = ?',
                [$value, $name]
            );
        }

        DB::commit();
    } catch (Throwable $e) {
        if (DB::inTransaction()) {
            try {
                DB::rollBack();
            } catch (Throwable $rollbackEx) {
                error_log_throwable($rollbackEx);
            }
        }

        error_log_throwable($e);
        redirect('admin/settings', $e->getMessage(), 'info');
    }

    // Rebuild cache after successful DB update
    try {
        DB::rebuildSettingsCache($cacheFile);
    } catch (Throwable $e) {
        error_log_throwable($e);
        redirect(
            'admin/settings',
            __('Settings were saved, but the settings cache could not be rebuilt.'),
            'info'
        );
    }

    redirect('admin/settings', __('Settings Updated'), 'success');
}

// ------------------------------------------------------------------
// Load current settings
// ------------------------------------------------------------------
$rows = DB::run(
    'SELECT name, value, type FROM settings ORDER BY name ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$settings = [];

foreach ($rows as $row) {
    $name  = (string) $row['name'];
    $value = $row['value'];
    $type  = (string) $row['type'];

    // Convert database value to its correct PHP type
    $current = match ($type) {
        'bool' => in_array(
            strtolower((string) $value),
            ['1', 'true'],
            true
        ),

        'int' => (int) $value,

        'float' => (float) $value,

        'array' => json_decode(
            (string) $value,
            true,
            512,
            JSON_THROW_ON_ERROR
        ),

        default => (string) $value,
    };

    $row['display_value'] = $current;

    $settings[$name] = $row;
}

// ------------------------------------------------------------------
// Page output
// ------------------------------------------------------------------
theme_admin_header(__('Website Settings'));
block_begin(__('Website Settings'));
theme_admin_panel();
render_flash();
?>

<!-- === Settings form === -->
<form method="post" action="<?= e(url('admin/settings')) ?>" autocomplete="off">
    <?= csrf_field() ?>

    <div class="alert alert-info">
        <?= e(__('Changes are saved to the database and the settings cache is rebuilt automatically. Refresh the page after submitting to see the updated values.')) ?>
    </div>

    <?php foreach ($sections as $sectionName => $sectionItems) : ?>
        <?php
        $sectionSettings = array_filter(
            array_keys($sectionItems),
            static fn(string $key): bool => isset($settings[$key])
        );

        if ($sectionSettings === []) {
            continue;
        }
        ?>

        <!-- === Section: <?= e($sectionName) ?> === -->
        <div class="settings-section">
            <h3 class="settings-section-title">
                <?= e(__($sectionName)) ?>
            </h3>

            <div class="table-responsive">
                <table class="table">
                    <tbody>
                    <?php foreach ($sectionSettings as $name) : ?>
                        <?php
                        $row       = $settings[$name];
                        $type      = (string) $row['type'];
                        $isSecret  = in_array($name, $secretSettings, true);
                        $info      = $sectionItems[$name];
                        $current   = $row['display_value'];
                        $label     = ucwords(str_replace(['_', '-'], ' ', $name));
                        $fieldName = "settings[{$name}]";
                        $hasDefault = array_key_exists($name, $defaults);
                        ?>

                        <tr>
                            <th style="width:35%; vertical-align:middle; background-color:transparent">
                                <?= e(__($label)) ?>

                                <span class="setting-description">
                                    <?= e($info['description']) ?>
                                </span>

                                <?php if ($info['used_in'] !== '') : ?>
                                    <span class="setting-location">
                                        <?= e(__('Used in:')) ?> <?= e($info['used_in']) ?>
                                    </span>
                                <?php endif; ?>

                                <?php if ($isSecret) : ?>
                                    <span class="setting-description">
                                        <?= e(__('Leave blank to keep the existing value.')) ?>
                                    </span>
                                <?php endif; ?>
                            </th>

                            <td class="setting-field">
                                <div class="setting-row-controls">
                                    <div class="flex-grow-1">
                                        <?php if ($type === 'bool') : ?>
                                            <input type="hidden" name="<?= e($fieldName) ?>" value="0">
                                            <label class="mb-0">
                                                <input
                                                    type="checkbox"
                                                    name="<?= e($fieldName) ?>"
                                                    value="1"
                                                    <?= $current ? 'checked' : '' ?>
                                                >
                                                <?= e(__('Enabled')) ?>
                                            </label>

                                        <?php elseif ($type === 'array') : ?>
                                            <textarea
                                                name="<?= e($fieldName) ?>"
                                                class="form-control"
                                                rows="5"
                                                spellcheck="false"
                                            ><?= e(
                                                json_encode(
                                                    $current,
                                                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                                                ) ?: '[]'
                                            ) ?></textarea>
                                            <small class="text-muted d-block mt-1">
                                                <?= e(__('Enter a valid JSON array or object.')) ?>
                                            </small>

                                        <?php elseif ($isSecret) : ?>
                                            <input
                                                type="password"
                                                name="<?= e($fieldName) ?>"
                                                class="form-control"
                                                value=""
                                                autocomplete="new-password"
                                                placeholder="<?= e(__('Leave blank to keep existing value')) ?>"
                                                <?php if ($name === 'SITE_SECRET') : ?>
                                                    minlength="32"
                                                    maxlength="32"
                                                    pattern=".{32}"
                                                    title="<?= e(__('SITE_SECRET must be exactly 32 characters.')) ?>"
                                                <?php endif; ?>
                                            >
                                            <?php if ($name === 'SITE_SECRET') : ?>
                                                <small class="text-muted d-block mt-1">
                                                    <?= e(__('Exactly 32 characters required.')) ?>
                                                </small>
                                            <?php endif; ?>

                                        <?php elseif ($type === 'int') : ?>
                                            <input
                                                type="number"
                                                name="<?= e($fieldName) ?>"
                                                class="form-control"
                                                value="<?= e((string) $current) ?>"
                                                step="1"
                                            >

                                        <?php elseif ($type === 'float') : ?>
                                            <input
                                                type="number"
                                                name="<?= e($fieldName) ?>"
                                                class="form-control"
                                                value="<?= e((string) $current) ?>"
                                                step="any"
                                            >

                                        <?php else : ?>
                                            <input
                                                type="text"
                                                name="<?= e($fieldName) ?>"
                                                class="form-control"
                                                value="<?= e((string) $current) ?>"
                                            >
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($hasDefault) : ?>
                                        <button
                                            type="submit"
                                            name="reset_setting"
                                            value="<?= e($name) ?>"
                                            class="btn btn-sm btn-outline-secondary flex-shrink-0"
                                            onclick="return confirm(<?= json_encode(
                                                __('Reset “%s” to its default value?', $name),
                                                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                                            ) ?>);"
                                            title="<?= e(__('Reset to default')) ?>"
                                        >
                                            <?= e(__('Reset')) ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <!-- === /Section: <?= e($sectionName) ?> === -->
    <?php endforeach; ?>

    <div class="text-center mt-4 mb-4">
        <button type="submit" class="ttbtn">
            <?= e(__('Save Settings')) ?>
        </button>
    </div>
</form>
<!-- === /Settings form === -->

<?php
block_end();
theme_admin_footer();