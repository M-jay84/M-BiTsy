<?php

declare(strict_types=1);

namespace Backend\Libs\Torrents;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Bencode encoder / decoder (BitTorrent meta-info format).
 *
 * Supports integers, byte strings, lists, and dictionaries.
 * Nesting is capped at MAX_DEPTH to avoid stack exhaustion on hostile input.
 *
 * Format quick reference:
 *   i123e          integer 123
 *   4:wiki         string "wiki" (length-prefix)
 *   l…e            list
 *   d…e            dictionary (keys must be sorted when encoding)
 */
final class Bencode
{
    /** Maximum nesting depth for decode / skip (DoS protection). */
    private const MAX_DEPTH = 100;

    // =========================================================================
    // 1. Public API — decode / encode
    // =========================================================================

    /**
     * Decode a complete bencoded string.
     *
     * The whole input must be one value — trailing bytes are an error.
     *
     * @param string $data Raw bencoded bytes
     * @param int    $pos  Current read position (advanced by reference)
     *
     * error() On malformed data or trailing bytes
     */
    public static function decode(string $data, int &$pos = 0): mixed
    {
        $value = self::decodeValue($data, $pos, 0);

        // Ensure nothing remains after the root value.
        if ($pos !== strlen($data)) {
            error(__('Bencode - Unexpected data after bencoded value.'));
        }

        return $value;
    }

    /**
     * Encode a PHP value to bencode.
     *
     * Rules:
     *   - Sequential arrays → lists
     *   - Associative arrays → dictionaries (keys sorted as strings)
     *   - Empty arrays under context keys "piece layers" / "file tree"
     *     stay dictionaries (BEP 52 requires dict, not list)
     *
     * @param mixed       $value      int | string | array
     * @param string|null $contextKey Parent key name (affects empty-array handling)
     *
     * error() On unsupported types
     */
    public static function encode(mixed $value, ?string $contextKey = null): string
    {
        if (is_int($value)) {
            return 'i' . $value . 'e';
        }

        if (is_string($value)) {
            return strlen($value) . ':' . $value;
        }

        if (!is_array($value)) {
            error(__('Bencode - Unsupported bencode value type.'), 'warning');
        }

        // BEP 52: empty "piece layers" / "file tree" must remain dictionaries.
        $emptyDictionary = $value === []
            && in_array($contextKey, ['piece layers', 'file tree'], true);

        // Sequential list (unless forced to dictionary above).
        if (array_is_list($value) && !$emptyDictionary) {
            $result = 'l';
            foreach ($value as $item) {
                $result .= self::encode($item);
            }
            return $result . 'e';
        }

        // Dictionary — keys must be encoded as strings and sorted.
        $dictionary = [];
        foreach ($value as $key => $item) {
            $dictionary[(string) $key] = $item;
        }
        ksort($dictionary, SORT_STRING);

        $result = 'd';
        foreach ($dictionary as $key => $item) {
            $result .= self::encode((string) $key);

            // Propagate "file tree" context so nested empty dicts stay dicts.
            $childContext = $contextKey === 'file tree' ? 'file tree' : (string) $key;
            $result .= self::encode($item, $childContext);
        }

        return $result . 'e';
    }

    // =========================================================================
    // 2. File helpers
    // =========================================================================

    /**
     * Read and decode a torrent file from disk.
     *
     * @return array<string, mixed> Root dictionary
     */
    public static function load(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            error(__('Bencode - Torrent file cannot be read.'), 'warning');
        }

        $data = file_get_contents($path);
        if ($data === false) {
            error(__('Bencode - Unable to read torrent file.'), 'warning');
        }

        $decoded = self::decode($data);
        if (!is_array($decoded)) {
            error(__('Bencode - Torrent root must be a dictionary.'), 'warning');
        }

        return $decoded;
    }

    /**
     * Encode and write a value to disk (atomic-ish with LOCK_EX).
     */
    public static function dump(string $path, array $data): bool
    {
        $encoded = self::encode($data);
        return file_put_contents($path, $encoded, LOCK_EX) !== false;
    }

    // =========================================================================
    // 3. Raw info-bytes helpers (preserve exact hash)
    // =========================================================================

    /**
     * Extract the original encoded value for a top-level dictionary key.
     *
     * Used so the info-hash is computed from the exact uploaded info bytes,
     * not a re-encoded version that might differ in key order or whitespace.
     *
     * @return string|null Raw bencoded value, or null if the key is absent
     */
    public static function extractDictionaryValue(string $data, string $wantedKey): ?string
    {
        $pos    = 0;
        $length = strlen($data);

        if ($length === 0 || $data[$pos] !== 'd') {
            error(__('Bencode - Bencode root must be a dictionary.'), 'warning');
        }

        $pos++; // skip leading 'd'

        while ($pos < $length && $data[$pos] !== 'e') {
            $key   = self::decodeString($data, $pos);
            $start = $pos;                 // start of the value
            self::skipValue($data, $pos, 0); // advance past the value without decoding

            if ($key === $wantedKey) {
                return substr($data, $start, $pos - $start);
            }
        }

        if ($pos >= $length || $data[$pos] !== 'e') {
            error(__('Bencode - Unterminated root dictionary.'), 'warning');
        }

        return null;
    }

    /**
     * Encode a root dictionary while keeping one value as raw bencoded bytes.
     *
     * Typical use: re-emit a torrent with the original "info" section untouched
     * so the info-hash stays identical.
     *
     * @param array<string, mixed> $dictionary
     * @param string               $rawKey     Key whose value is already encoded
     * @param string               $rawValue   Pre-encoded bencode for that key
     */
    public static function encodeDictionaryWithRawValue(
        array $dictionary,
        string $rawKey,
        string $rawValue
    ): string {
        if (!array_key_exists($rawKey, $dictionary)) {
            error(__('Bencode - Raw dictionary key does not exist.'), 'warning');
        }

        ksort($dictionary, SORT_STRING);

        $result = 'd';
        foreach ($dictionary as $key => $value) {
            $result .= self::encode((string) $key);
            $result .= ((string) $key === $rawKey)
                ? $rawValue
                : self::encode($value);
        }

        return $result . 'e';
    }

    // =========================================================================
    // 4. Internal decode / skip
    // =========================================================================

    /**
     * Decode a single value at the current position (recursive).
     *
     * @param int $depth Current nesting depth
     */
    private static function decodeValue(string $data, int &$pos, int $depth): mixed
    {
        if ($depth > self::MAX_DEPTH) {
            error(__('Bencode - Bencode nesting limit exceeded.'), 'warning');
        }

        $length = strlen($data);
        if ($pos >= $length) {
            error(__('Bencode - Unexpected end of bencoded data.'), 'warning');
        }

        $char = $data[$pos];

        // ---- Integer: i123e ----
        if ($char === 'i') {
            $pos++;
            $end = strpos($data, 'e', $pos);
            if ($end === false) {
                error(__('Bencode - Unterminated bencode integer.'), 'warning');
            }

            $number = substr($data, $pos, $end - $pos);

            // Reject leading zeros and other non-canonical forms.
            if (!preg_match('/^(0|-?[1-9][0-9]*)$/D', $number)) {
                error(__('Bencode - Invalid bencode integer.'), 'warning');
            }

            $pos = $end + 1;
            $value = filter_var($number, FILTER_VALIDATE_INT);
            if ($value === false) {
                error(__('Bencode - Bencode integer is outside PHP integer range.'), 'warning');
            }

            return $value;
        }

        // ---- List: l…e ----
        if ($char === 'l') {
            $pos++;
            $result = [];
            while (true) {
                if ($pos >= $length) {
                    error(__('Bencode - Unterminated bencode list.'), 'warning');
                }
                if ($data[$pos] === 'e') {
                    $pos++;
                    return $result;
                }
                $result[] = self::decodeValue($data, $pos, $depth + 1);
            }
        }

        // ---- Dictionary: d…e ----
        if ($char === 'd') {
            $pos++;
            $result = [];
            while (true) {
                if ($pos >= $length) {
                    error(__('Bencode - Unterminated bencode dictionary.'), 'warning');
                }
                if ($data[$pos] === 'e') {
                    $pos++;
                    return $result;
                }

                $key = self::decodeString($data, $pos);
                if (array_key_exists($key, $result)) {
                    error(__('Bencode - Duplicate bencode dictionary key.'), 'warning');
                }
                $result[$key] = self::decodeValue($data, $pos, $depth + 1);
            }
        }

        // ---- String: 4:wiki ----
        if ($char >= '0' && $char <= '9') {
            return self::decodeString($data, $pos);
        }

        error(__('Bencode - Invalid bencode token.'), 'warning');
    }

    /**
     * Decode a length-prefixed string and advance $pos past it.
     */
    private static function decodeString(string $data, int &$pos): string
    {
        $length = strlen($data);
        $colon  = strpos($data, ':', $pos);

        if ($colon === false) {
            error(__('Bencode - Invalid bencode string length.'), 'warning');
        }

        $lengthText = substr($data, $pos, $colon - $pos);
        if (!preg_match('/^(0|[1-9][0-9]*)$/D', $lengthText)) {
            error(__('Bencode - Invalid bencode string length.'), 'warning');
        }

        $stringLength = filter_var($lengthText, FILTER_VALIDATE_INT);
        if ($stringLength === false) {
            error(__('Bencode - Bencode string is too large.'), 'warning');
        }

        $start = $colon + 1;
        if ($stringLength > $length - $start) {
            error(__('Bencode - Bencode string is truncated.'), 'warning');
        }

        $pos = $start + $stringLength;
        return substr($data, $start, $stringLength);
    }

    /**
     * Skip a value without fully decoding it (used by extractDictionaryValue).
     *
     * Advances $pos past the value at the current position.
     */
    private static function skipValue(string $data, int &$pos, int $depth): void
    {
        if ($depth > self::MAX_DEPTH) {
            error(__('Bencode - Bencode nesting limit exceeded.'), 'warning');
        }

        $length = strlen($data);
        if ($pos >= $length) {
            error(__('Bencode - Unexpected end of bencoded data.'), 'warning');
        }

        $char = $data[$pos];

        // Integer
        if ($char === 'i') {
            $pos++;
            $end = strpos($data, 'e', $pos);
            if ($end === false) {
                error(__('Bencode - Unterminated integer.'), 'warning');
            }
            $number = substr($data, $pos, $end - $pos);
            if (!preg_match('/^(0|-?[1-9][0-9]*)$/D', $number)) {
                error(__('Bencode - Invalid integer.'), 'warning');
            }
            $pos = $end + 1;
            return;
        }

        // String
        if ($char >= '0' && $char <= '9') {
            self::decodeString($data, $pos);
            return;
        }

        // List
        if ($char === 'l') {
            $pos++;
            while (true) {
                if ($pos >= $length) {
                    error(__('Bencode - Unterminated list.'), 'warning');
                }
                if ($data[$pos] === 'e') {
                    $pos++;
                    return;
                }
                self::skipValue($data, $pos, $depth + 1);
            }
        }

        // Dictionary
        if ($char === 'd') {
            $pos++;
            while (true) {
                if ($pos >= $length) {
                    error(__('Bencode - Unterminated dictionary.'), 'warning');
                }
                if ($data[$pos] === 'e') {
                    $pos++;
                    return;
                }
                self::decodeString($data, $pos);          // skip key
                self::skipValue($data, $pos, $depth + 1); // skip value
            }
        }

        error(__('Bencode - Invalid bencode token.'), 'warning');
    }
}