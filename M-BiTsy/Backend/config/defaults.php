<?php

declare(strict_types=1);

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Canonical default values for all site settings.
 *
 * Used by “Reset to default” and by DB::loadSettings() when the cache
 * is missing. Keys map 1:1 to the settings table (name / value / type).
 *
 * Notes for new readers:
 *   - SITE_SECRET must be a real 32-char random string in production
 *     (Auth remember-me HMAC depends on it).
 *   - Class thresholds (_VIP, _UPLOADER, …) are not stored here;
 *     use the groups / permissions tables instead.
 *   - HnR seed time is in SECONDS. Ratio wait / warnings are independent.
 *   - TORRENTTABLE_COLUMNS controls which columns TableHelper renders.
 */

return [

    // =========================================================================
    // 1. Core site
    // =========================================================================

    'SITENAME'     => 'M-BiTsy',                          // display name everywhere
    'SITEEMAIL'    => 'something@email.com',              // From: address for mail
    'SITE_SECRET'  => 'ea0b3fb4cd074531bf108798b329eadd', // 32-char secret for remember-me (CHANGE IN PROD)
    'SITE_ONLINE'  => true,                               // false → Auth::isClosed()
    'OFFLINEMSG'   => 'Site is down for a little while',  // message while offline
    'CHARSET'      => 'utf-8',                            // display charset
    'DEFAULTLANG'  => 'english',                          // Auth + load_language()
    'DEFAULTTHEME' => 'default',                          // theme resolution fallback

    // =========================================================================
    // 2. Tracker / announce
    // =========================================================================

    'ALLOWEXTERNAL'    => true,  // allow external torrents to be uploaded / listed
    'PEER_LIMIT'       => 50,    // max peers returned in a compact announce response
    'ANNOUNCEINTERVAL' => 600,   // 10 minutesseconds clients should wait between announces (cleanup uses ~2×)

    // =========================================================================
    // 3. Membership / access
    // =========================================================================

    'REQUESTSON'           => true,   // users may post requests
    'MEMBERSONLY'          => false,  // restrict most of the site to members
    'MEMBERSONLY_REDIRECT' => true,   // guests → login (Auth::enforceMembersOnly)
    'MEMBERSONLY_WAIT'     => true,   // apply low-ratio wait before download (TableHelper)
    'UPLOADERSONLY'        => false,  // only uploader-class may upload
    'INVITEONLY'           => false,  // registration only via invite
    'ENABLEINVITES'        => true,   // members may send invites
    'CONFIRMEMAIL'         => false,  // require email confirmation before activation
    'ACONFIRM'             => false,  // admin must confirm the account first
    'ACCOUNTMAX'           => 1,      // max accounts per IP (Ip::checkIP)
    'MAXUSERS'             => 20000,  // hard user limit (signup)
    'MAXUSERSINVITE'       => 50000,  // higher cap when joining via invite
    'SIGNUPTIMEOUT'        => 259200, // cleanup: remove pending signups after this many seconds (3 days)
    'WELCOMEPM_MSG'        => 'Thank you for registering at our tracker! Please remember to keep your ratio at 1.00 or greater',

    // =========================================================================
    // 4. Security
    // =========================================================================

    'CAPTCHA_ON'     => false, // Cloudflare Turnstile (requires a Turnstile account)
    'CAPTCHA_KEY'    => '',    // public site key
    'CAPTCHA_SECRET' => '',    // private secret key
    'CSRF_Token'     => true, // CSRF validation on/off (helper_functions)
    'IPCHECK'        => false, // force IP checks on signup

    // =========================================================================
    // 5. Uploads / images
    // =========================================================================

    'ANONYMOUSUPLOAD'   => false, // hide uploader name by default
    'UPLOADRULES'       => 'You should also include a .nfo file wherever possible<br />Try to make sure your torrent is well-seeded for at least 24 hours<br />Do not re-release material that is still active',
    'IMAGEMAXFILESIZE'  => 524288, // max upload image size in bytes (512 KiB)
    'ALLOWEDIMAGETYPES' => [
        'image/gif'  => '.gif',
        'image/jpeg' => '.jpg',
        'image/jpg'  => '.jpg',
        'image/png'  => '.png',
        'image/webp' => '.webp',
    ],

    // =========================================================================
    // 6. Browse / UI
    // =========================================================================

    // Public pages still reachable when MEMBERSONLY_REDIRECT is on.
    'ISURL' => [
        'authorise/login',
        'authorise/logout',
        'authorise/signup',
        'contact/view',
        'recover/view',
        'recover/confirm',
    ],

    // Columns on torrent list tables (TableHelper::torrentTable).
    // Available keys:
    //   category, name, dl, magnet, uploader, tube, tmdb, comments, nfo,
    //   size, completed, seeders, leechers, health, external, added,
    //   wait, rating, admin
    'TORRENTTABLE_COLUMNS' => 'category,name,dl,magnet,uploader,size,completed,seeders,leechers,health,external,added',

    'FORUMS'                 => true,  // enable forums
    'FORUMS_GUESTREAD'       => true,  // guests may read (ForumsHelper::forum_guard)
    'FORUMONINDEX'           => true,  // show forum block on home
    'LATESTFORUMPOSTONINDEX' => true,  // latest topics block on home
    'SHOUTBOX'               => true,  // enable shoutbox
    'NEWSON'                 => true,  // enable news
    'DISCLAIMERON'           => true,  // footer disclaimer text
    'YOU_TUBE'               => true,  // YouTube field on upload / view
    'FORCETHANKS'            => false, // must thank uploader before download
    'ALLOWLIKES'             => true,  // likes + thanks system

    // =========================================================================
    // 7. TMDB / OMDb / RAWG
    // =========================================================================

    '_TMDBAPIKEY' => '',      // leave blank if unused
    '_TMDBLANG'   => 'en-US', // language code for TMDB requests
    '_TMDBswitch' => false,   // master switch for media lookup UI
    '_OMDBAPIKEY' => '',      // leave blank if unused
    '_RAWGAPIKEY' => '',      // leave blank if unused

    // =========================================================================
    // 8. Freeleech / bonus / economy
    // =========================================================================

    'FREELEECHGBON'  => false,      // auto freeleech large torrents (CleanupHelper)
    'FREELEECHGB'    => 8589934592, // size threshold in bytes (8 GiB)
    'CURRENCYSYMBOL' => '£',        // donations / shop display
    'BONUSPERTIME'   => 0.1,        // seedbonus awarded per seeded torrent per tick
    'ADDBONUS'       => 3600,       // every hour bonus task interval in seconds

    // =========================================================================
    // 9. Cache / cleanup / retention
    // =========================================================================

    'CACHE_TYPE'            => 'disk',      // disk | redis | memcached | apcu
    'MEMCACHE_HOST'         => 'localhost',
    'MEMCACHE_PORT'         => 11211,
    'AUTOCLEANINTERVAL'     => 600,         // seconds between CleanupHelper::autoClean runs
    'MAXDEADTORRENTTIMEOUT' => 21600,       // hide local torrents with no peers after this many seconds
    'LOGCLEAN'              => 28,          // days to keep site log rows

    // =========================================================================
    // 10. Mail
    // =========================================================================

    'mail_type'      => 'php',       // php | smtp | phpmailer | pear
    'mail_smtp_host' => 'localhost',
    'mail_smtp_port' => 25,
    'mail_smtp_ssl'  => false,       // true → SMTPS (465) or STARTTLS
    'mail_smtp_auth' => false,
    'mail_smtp_user' => '',
    'mail_smtp_pass' => '',

    // =========================================================================
    // 11. Ratio wait rules (TableHelper::waitHours)
    // =========================================================================
    // Applied only when MEMBERSONLY_WAIT is on and the user’s class is in CLASS_WAIT.
    // First matching band (lowest ratio / gigs) wins.

    'CLASS_WAIT' => 1, // CSV of group_ids subject to wait (e.g. "1" or "1,2")
    'GIGSA' => 1, 'RATIOA' => 0.5,  'A_WAIT' => 24, // hours
    'GIGSB' => 3, 'RATIOB' => 0.65, 'B_WAIT' => 12,
    'GIGSC' => 5, 'RATIOC' => 0.8,  'C_WAIT' => 6,
    'GIGSD' => 7, 'RATIOD' => 0.95, 'D_WAIT' => 2,

    // =========================================================================
    // 12. Ratio warnings (CleanupHelper::ratioWarn)
    // =========================================================================
    // Auto-warn users whose share ratio is too low after enough download volume.
    // Warning type stored as: 'Poor Ratio'
    // Cleared automatically when uploaded/downloaded ratio recovers.

    'RATIOENABLE'          => true,  // master switch for ratio display
    'RATIOWARNENABLE'      => true,  // master switch for ratio warnings
    'RATIOWARNMINRATIO'    => 0.4,   // warn when ratio is below this
    'RATIOWARN_MINGIGS'    => 4,     // only after this many GiB downloaded
    'RATIOWARN_DAYSTOWARN' => 14,    // warning length in days
    'RATIOWARN_EXCLUDED'   => [],    // group_ids never ratio-warned
    'RATIOWARN_STOP_DL'    => true,  // set downloadbanned while warning is active

    // =========================================================================
    // 13. Hit & Run (CleanupHelper::hitAndRun)
    // =========================================================================
    // After a completed download, user must seed for HNR_SEEDTIME seconds.
    // Seed time is stored in snatched.last_time (seconds, only while seeding).
    //
    // Mark as HnR when:
    //   - download completed
    //   - seed time still below HNR_SEEDTIME
    //   - user is not currently seeding that torrent
    //   - last seed activity older than HNR_GRACE_HOURS
    //   - (optional) torrent ratio below HNR_MIN_RATIO
    //
    // Cure when seed time met, optional ratio met, trade/bonus, or staff clear.

    'HNR_ENABLED'     => true,   // master switch (also gated by HNR_ON in some call sites)
    'HNR_SEEDTIME'    => 172800, // required seed time in seconds (48h)
    'HNR_MIN_RATIO'   => 0.0,    // per-torrent min ratio; 0 = ignore
    'HNR_GRACE_HOURS' => 6,      // hours after last seed before mark HnR
    'HNR_WARN_DAYS'   => 3,      // pending days before hitrunwarn = yes
    'HNR_WARN'        => 3,      // active HnR count → warning (type HnR, 30 days)
    'HNR_STOP_DL'     => 5,      // active HnR count → downloadbanned
    'HNR_BAN'         => 10,     // active HnR count → account disabled

    // =========================================================================
    // 14. Global warning ladder (CleanupHelper::applyWarningLadder)
    // =========================================================================
    // Counts every active row in warnings (Manual, Poor Ratio, HnR, …).
    // Works together with HnR count rules and RATIOWARN_STOP_DL.
    // downloadbanned is set by thresholds but never auto-cleared (staff only).

    'WARN_DLBAN_COUNT' => 2, // ≥ this many active warnings → downloadbanned = yes
    'WARN_BAN_COUNT'   => 3, // ≥ this many active warnings → enabled = no
];