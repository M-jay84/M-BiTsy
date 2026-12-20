<?php

declare(strict_types=1);

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Language loading and translation helpers.
 *
 * Priority for chosen language:
 *   1. $_SESSION['language']
 *   2. CONFIG['DEFAULTLANG']
 *   3. "english"
 *
 * Language files live in LANG_PATH/{name}.php and must define:
 *   const LANG = [ 'KEY' => 'Text', … ];
 * or
 *   define('LANG', [ … ]);
 */

// =============================================================================
// 1. Load language pack
// =============================================================================

/**
 * Load the active language file.
 *
 * Sanitises the language code (letters only), falls back to english
 * when the file is missing, then requires the file so LANG is defined.
 */
function load_language(): void
{
    // session → config → hard default
    $lang = $_SESSION['language'] ?? (CONFIG['DEFAULTLANG'] ?? 'english');

    if (!is_string($lang) || $lang === '') {
        $lang = 'english';
    }

    // Letters only — prevent path tricks.
    $lang = preg_replace('/[^a-z]/i', '', $lang) ?? 'english';
    $lang = strtolower($lang);

    if ($lang === '') {
        $lang = 'english';
    }

    $base = rtrim((string) LANG_PATH, "/\\");
    $file = $base . '/' . $lang . '.php';

    // Missing pack → try english.
    if (!is_file($file)) {
        $file = $base . '/english.php';
        $lang = 'english';
    }

    // Still nothing — __() will return keys as-is.
    if (!is_file($file)) {
        return;
    }

    require $file;

    // Remember the resolved language for the rest of the request.
    $GLOBALS['MBITSY_LANG'] = $lang;
}

// =============================================================================
// 2. Translate
// =============================================================================

/**
 * Translate a language key.
 *
 * Examples:
 *   __('Home')
 *   __('No file %s', $filename)
 *   __('Username too long %d', 20)
 *
 * Extra arguments are passed to vsprintf() when the string contains %s / %d / etc.
 * Missing keys are returned unchanged.
 *
 * @param string $key   Language array key
 * @param mixed  ...$args Optional sprintf arguments
 */
function __(string $key, mixed ...$args): string
{
    // No language pack loaded — return the key itself.
    if (!defined('LANG') || !is_array(LANG)) {
        $text = $key;
    } else {
        $text = LANG[$key] ?? $key;

        if (!is_string($text)) {
            $text = $key;
        }
    }

    // No placeholders to fill.
    if ($args === []) {
        return $text;
    }

    // Only scalars are safe for vsprintf.
    $safe = [];

    foreach ($args as $arg) {
        if (is_scalar($arg) || $arg === null) {
            $safe[] = $arg;
        } else {
            $safe[] = '';
        }
    }

    $formatted = @vsprintf($text, $safe);

    return $formatted !== false ? $formatted : $text;
}

// =============================================================================
// 3. Current language
// =============================================================================

/**
 * Current resolved language code (after load_language()).
 */
function current_language(): string
{
    return (string) ($GLOBALS['MBITSY_LANG'] ?? 'english');
}