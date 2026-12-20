<?php

declare(strict_types=1);

namespace Backend\Libs\Torrents;

use Closure;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * BitTorrent metafile (.torrent) reader / writer.
 *
 * Supports:
 *   - v1 (BEP 3)
 *   - v2 (BEP 52)
 *   - hybrid (v1 + v2)
 *
 * Original encoded "info" bytes are retained when loading so info-hashes
 * match the uploaded file until the info dictionary is deliberately changed.
 *
 * Typical flow:
 *   $t = TorrentFile::load($path);
 *   $hash = $t->getInfoHash();
 *   $files = $t->getFileList();
 *   $t->setAnnounce($tracker)->setPrivate(true)->dump($outPath);
 */
class TorrentFile
{
    public const PROTOCOL_V1     = 'v1';
    public const PROTOCOL_V2     = 'v2';
    public const PROTOCOL_HYBRID = 'hybrid';

    public const FILEMODE_SINGLE = 'single';
    public const FILEMODE_MULTI  = 'multi';

    /** Decoded root dictionary. */
    /** @var array<string, mixed> */
    private array $data;

    /** Per-request memoisation (protocol, filemode, parse results). */
    /** @var array<string, mixed> */
    private array $cache = [];

    /** Optional per-file callback during parse(). */
    private ?Closure $parseValidator = null;

    /**
     * Original encoded info dictionary bytes (exact bytes for hashing).
     * Cleared when the info dictionary is modified via setInfoField / clean, etc.
     */
    private ?string $originalInfoBytes = null;

    /**
     * @param array<string, mixed> $data
     * @param string|null          $originalInfoBytes Raw "info" section from the uploaded file
     */
    private function __construct(array $data, ?string $originalInfoBytes = null)
    {
        if (!isset($data['info']) || !is_array($data['info'])) {
            error(__('Torrent File - Torrent is missing its info dictionary.'), 'warning');
        }

        $info = $data['info'];

        if (
            !isset($info['piece length'])
            || !is_int($info['piece length'])
            || $info['piece length'] <= 0
        ) {
            error(__('Torrent File - Invalid torrent piece length.'), 'warning');
        }

        if (
            !isset($info['name'])
            || !is_string($info['name'])
            || $info['name'] === ''
        ) {
            error(__('Torrent File - Invalid torrent name.'), 'warning');
        }

        $this->data = $data;
        $this->originalInfoBytes = $originalInfoBytes;
    }

    // =========================================================================
    // 1. Loading and saving
    // =========================================================================

    /**
     * Load a .torrent file from disk.
     */
    public static function load(string $path): self
    {
        if (!is_file($path) || !is_readable($path)) {
            error(__('Torrent File - Torrent file cannot be read.'), 'warning');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            error(__('Torrent File - Unable to read torrent file.'), 'warning');
        }

        return self::loadFromString($contents);
    }

    /**
     * Load from a raw bencoded string (e.g. upload contents).
     *
     * Preserves the original "info" bytes so hashes stay stable.
     */
    public static function loadFromString(string $string): self
    {
        $data = Bencode::decode($string);

        if (!is_array($data)) {
            error(__('Torrent File - Torrent root must be a dictionary.'), 'warning');
        }

        $infoBytes = Bencode::extractDictionaryValue($string, 'info');
        if ($infoBytes === null) {
            error(__('Torrent File - Torrent is missing its info dictionary.'), 'warning');
        }

        return new self($data, $infoBytes);
    }

    /**
     * Write the torrent to disk.
     */
    public function dump(string $path): bool
    {
        return file_put_contents($path, $this->dumpToString(), LOCK_EX) !== false;
    }

    /**
     * Encode the torrent to a bencoded string.
     *
     * Uses original info bytes when still available (hash-preserving).
     */
    public function dumpToString(): string
    {
        if ($this->originalInfoBytes !== null) {
            return Bencode::encodeDictionaryWithRawValue(
                $this->data,
                'info',
                $this->originalInfoBytes
            );
        }

        return Bencode::encode($this->data);
    }

    // =========================================================================
    // 2. Root dictionary
    // =========================================================================

    /**
     * @return array<string, mixed>
     */
    public function getRootData(): array
    {
        return $this->data;
    }

    public function getRootField(string $field, mixed $default = null): mixed
    {
        return $this->data[$field] ?? $default;
    }

    public function setRootField(string $field, mixed $value): self
    {
        if ($field === 'info') {
            if (!is_array($value)) {
                error(__('Torrent File - The info field must be an array.'), 'warning');
            }
            $this->data['info'] = $value;
            $this->invalidateInfo(); // hash will change
            return $this;
        }

        $this->data[$field] = $value;
        return $this;
    }

    public function unsetRootField(string $field): self
    {
        if ($field === 'info') {
            error(__('Torrent File - The info dictionary cannot be removed.'), 'warning');
        }

        unset($this->data[$field]);
        return $this;
    }

    /**
     * Keep only standard root keys plus any extra allowed keys.
     *
     * Always keeps: announce, info, piece layers.
     *
     * @param list<string> $allowedKeys Extra keys to retain
     */
    public function cleanRootFields(array $allowedKeys = [
        'comment',
        'created by',
        'creation date',
    ]): self {
        $allowedKeys = array_merge([
            'announce',
            'info',
            'piece layers',
        ], $allowedKeys);

        foreach (array_keys($this->data) as $key) {
            if (!in_array($key, $allowedKeys, true)) {
                unset($this->data[$key]);
            }
        }

        return $this;
    }

    // ---- Convenience getters / setters for common root fields ----

    public function getAnnounce(): ?string
    {
        $value = $this->getRootField('announce');
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            error(__('Torrent File - Invalid torrent announce URL.'), 'warning');
        }
        return $value;
    }

    public function setAnnounce(string $value): self
    {
        return $this->setRootField('announce', $value);
    }

    /**
     * @return list<mixed>|null
     */
    public function getAnnounceList(): ?array
    {
        $value = $this->getRootField('announce-list');
        if ($value === null) {
            return null;
        }
        if (!is_array($value)) {
            error(__('Torrent File - Invalid torrent announce list.'), 'warning');
        }
        return $value;
    }

    /**
     * @param list<mixed> $value
     */
    public function setAnnounceList(array $value): self
    {
        return $this->setRootField('announce-list', $value);
    }

    public function getComment(): ?string
    {
        $value = $this->getRootField('comment');
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            error(__('Torrent File - Invalid torrent comment.'), 'warning');
        }
        return $value;
    }

    public function setComment(string $value): self
    {
        return $this->setRootField('comment', $value);
    }

    public function getCreatedBy(): ?string
    {
        $value = $this->getRootField('created by');
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            error(__('Torrent File - Invalid torrent created-by field.'), 'warning');
        }
        return $value;
    }

    public function setCreatedBy(string $value): self
    {
        return $this->setRootField('created by', $value);
    }

    public function getCreationDate(): ?int
    {
        $value = $this->getRootField('creation date');
        if ($value === null) {
            return null;
        }
        if (!is_int($value)) {
            error(__('Torrent File - Invalid torrent creation date.'), 'warning');
        }
        return $value;
    }

    public function setCreationDate(int $value): self
    {
        return $this->setRootField('creation date', $value);
    }

    public function getHttpSeeds(): mixed
    {
        return $this->getRootField('httpseeds');
    }

    public function setHttpSeeds(mixed $value): self
    {
        return $this->setRootField('httpseeds', $value);
    }

    public function getNodes(): mixed
    {
        return $this->getRootField('nodes');
    }

    public function setNodes(mixed $value): self
    {
        return $this->setRootField('nodes', $value);
    }

    public function getUrlList(): mixed
    {
        return $this->getRootField('url-list');
    }

    public function setUrlList(mixed $value): self
    {
        return $this->setRootField('url-list', $value);
    }

    // =========================================================================
    // 3. Info dictionary
    // =========================================================================

    /**
     * @return array<string, mixed>
     */
    public function getInfoData(): array
    {
        return $this->data['info'];
    }

    public function getInfoField(string $field, mixed $default = null): mixed
    {
        return $this->data['info'][$field] ?? $default;
    }

    public function setInfoField(string $field, mixed $value): self
    {
        $this->data['info'][$field] = $value;
        $this->invalidateInfo(); // hash will change
        return $this;
    }

    public function unsetInfoField(string $field): self
    {
        unset($this->data['info'][$field]);
        $this->invalidateInfo();
        return $this;
    }

    /**
     * Keep only standard info keys plus any extra allowed keys.
     *
     * Warning: changing info fields changes the info hash.
     *
     * @param list<string> $allowedKeys
     */
    public function cleanInfoFields(array $allowedKeys = [
        'name.utf8',
        'name.utf-8',
        'md5sum',
        'sha1',
        'source',
        'file-duration',
        'file-media',
        'profiles',
        'x_cross_seed',
        'unique',
    ]): self {
        $allowedKeys = array_merge([
            'name',
            'private',
            'piece length',
            'files',
            'pieces',
            'length',
            'file tree',
            'meta version',
        ], $allowedKeys);

        foreach (array_keys($this->data['info']) as $key) {
            if (!in_array($key, $allowedKeys, true)) {
                unset($this->data['info'][$key]);
            }
        }

        $this->invalidateInfo();
        return $this;
    }

    /**
     * Drop original info bytes and cached derived data.
     * Call whenever the info dictionary is mutated.
     */
    private function invalidateInfo(): void
    {
        $this->originalInfoBytes = null;
        $this->cache = [];
    }

    /**
     * Bytes used for hashing: original upload bytes when available, else re-encode.
     */
    private function getInfoString(): string
    {
        return $this->originalInfoBytes ?? Bencode::encode($this->data['info']);
    }

    // =========================================================================
    // 4. Protocol and file mode
    // =========================================================================

    /**
     * Detect protocol: v1 | v2 | hybrid.
     *
     * - no meta version          → v1
     * - meta version 2 + pieces  → hybrid
     * - meta version 2 only      → v2
     */
    public function getProtocol(): string
    {
        if (isset($this->cache['protocol'])) {
            return (string) $this->cache['protocol'];
        }

        $version = $this->getInfoField('meta version');

        if ($version === null) {
            return $this->cache['protocol'] = self::PROTOCOL_V1;
        }

        if ($version !== 2) {
            error(__('Torrent File - Unsupported torrent meta version.'), 'warning');
        }

        return $this->cache['protocol'] = array_key_exists('pieces', $this->data['info'])
            ? self::PROTOCOL_HYBRID
            : self::PROTOCOL_V2;
    }

    /**
     * Detect single-file vs multi-file layout.
     */
    public function getFileMode(): string
    {
        if (isset($this->cache['filemode'])) {
            return (string) $this->cache['filemode'];
        }

        // v1 / hybrid: "length" key means single-file.
        if ($this->getProtocol() !== self::PROTOCOL_V2) {
            return $this->cache['filemode'] = array_key_exists('length', $this->data['info'])
                ? self::FILEMODE_SINGLE
                : self::FILEMODE_MULTI;
        }

        // v2: single-file tree has exactly one top-level entry whose value is a file node.
        $tree = $this->getInfoField('file tree', []);
        if (!is_array($tree) || count($tree) !== 1) {
            return $this->cache['filemode'] = self::FILEMODE_MULTI;
        }

        $file = reset($tree);
        if (
            is_array($file)
            && array_key_exists('', $file)
            && is_array($file[''])
            && array_key_exists('length', $file[''])
        ) {
            return $this->cache['filemode'] = self::FILEMODE_SINGLE;
        }

        return $this->cache['filemode'] = self::FILEMODE_MULTI;
    }

    public function getPieceLength(): int
    {
        $value = $this->getInfoField('piece length');
        if (!is_int($value) || $value <= 0) {
            error(__('Torrent File - Invalid torrent piece length.'), 'warning');
        }
        return $value;
    }

    /**
     * Prefer UTF-8 name variants when present.
     */
    public function getName(): string
    {
        $name = $this->getInfoField('name.utf-8');
        if (!is_string($name) || $name === '') {
            $name = $this->getInfoField('name.utf8');
        }
        if (!is_string($name) || $name === '') {
            $name = $this->getInfoField('name');
        }
        if (!is_string($name) || $name === '') {
            error(__('Torrent File - Invalid torrent name.'), 'warning');
        }
        return $name;
    }

    public function setName(string $name): self
    {
        // Reject path separators and empty / relative names.
        if (
            $name === ''
            || $name === '.'
            || $name === '..'
            || str_contains($name, '/')
            || str_contains($name, '\\')
            || str_contains($name, "\0")
        ) {
            error(__('Torrent File - Invalid torrent name.'), 'warning');
        }

        return $this->setInfoField('name', $name);
    }

    // =========================================================================
    // 5. Info hashes
    // =========================================================================

    /** SHA-1 of the info dict (v1 / hybrid only). */
    public function getInfoHashV1(bool $binary = false): ?string
    {
        if ($this->getProtocol() === self::PROTOCOL_V2) {
            return null;
        }
        return sha1($this->getInfoString(), $binary);
    }

    /** SHA-256 of the info dict (v2 / hybrid only). */
    public function getInfoHashV2(bool $binary = false): ?string
    {
        if ($this->getProtocol() === self::PROTOCOL_V1) {
            return null;
        }
        return hash('sha256', $this->getInfoString(), $binary);
    }

    /**
     * Preferred hash for display / storage: v1 when available, else v2.
     */
    public function getInfoHash(bool $binary = false): string
    {
        return $this->getInfoHashV1($binary)
            ?? $this->getInfoHashV2($binary)
            ?? '';
    }

    /**
     * @return array{v1: ?string, v2: ?string}
     */
    public function getInfoHashs(bool $binary = false): array
    {
        return [
            self::PROTOCOL_V1 => $this->getInfoHashV1($binary),
            self::PROTOCOL_V2 => $this->getInfoHashV2($binary),
        ];
    }

    /** Binary v1 hash for announce requests. */
    public function getInfoHashV1ForAnnounce(): ?string
    {
        return $this->getInfoHashV1(true);
    }

    /**
     * BEP 52: trackers use the first 20 bytes of the SHA-256 info hash.
     */
    public function getInfoHashV2ForAnnounce(): ?string
    {
        $hash = $this->getInfoHashV2(true);
        return $hash === null ? null : substr($hash, 0, 20);
    }

    /**
     * @return array{v1: ?string, v2: ?string}
     */
    public function getInfoHashsForAnnounce(): array
    {
        return [
            self::PROTOCOL_V1 => $this->getInfoHashV1ForAnnounce(),
            self::PROTOCOL_V2 => $this->getInfoHashV2ForAnnounce(),
        ];
    }

    // =========================================================================
    // 6. Source and private flag
    // =========================================================================

    public function getSource(): ?string
    {
        $value = $this->getInfoField('source');
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            error(__('Torrent File - Invalid torrent source.'), 'warning');
        }
        return $value;
    }

    /**
     * Set the source tag and remove cross-seed / unique keys that would
     * otherwise keep an old identity.
     */
    public function setSource(string $source): self
    {
        unset(
            $this->data['info']['x_cross_seed'],
            $this->data['info']['unique']
        );

        return $this->setInfoField('source', $source);
    }

    public function isPrivate(): bool
    {
        return $this->getInfoField('private') === 1;
    }

    public function setPrivate(bool $private): self
    {
        return $private
            ? $this->setInfoField('private', 1)
            : $this->unsetInfoField('private');
    }

    // =========================================================================
    // 7. Magnet link
    // =========================================================================

    /**
     * Build a magnet URI.
     *
     * @param bool $dn Include display name
     * @param bool $tr Include tracker list
     */
    public function getMagnetLink(bool $dn = true, bool $tr = true): string
    {
        $params = [];

        $v1 = $this->getInfoHashV1();
        if ($v1 !== null) {
            $params[] = 'xt=urn:btih:' . $v1;
        }

        $v2 = $this->getInfoHashV2();
        if ($v2 !== null) {
            // 1220 = multihash prefix for SHA-256 (BEP 9 / BEP 52).
            $params[] = 'xt=urn:btmh:1220' . $v2;
        }

        if ($dn) {
            $params[] = 'dn=' . rawurlencode($this->getName());
        }

        if ($tr) {
            $trackers = [];
            $announceList = $this->getAnnounceList();

            if ($announceList !== null) {
                foreach ($announceList as $tier) {
                    if (!is_array($tier)) {
                        continue;
                    }
                    foreach ($tier as $tracker) {
                        if (is_string($tracker) && $tracker !== '') {
                            $trackers[] = $tracker;
                        }
                    }
                }
            }

            // Fall back to single announce URL.
            if ($trackers === []) {
                $announce = $this->getAnnounce();
                if ($announce !== null && $announce !== '') {
                    $trackers[] = $announce;
                }
            }

            foreach (array_unique($trackers) as $tracker) {
                $params[] = 'tr=' . rawurlencode($tracker);
            }
        }

        return 'magnet:?' . implode('&', $params);
    }

    // =========================================================================
    // 8. Parse validator
    // =========================================================================

    /**
     * Optional callback invoked for each file during parse().
     *
     * Signature: function (string $leafName, array $pathParts): void
     * Throw / call error() inside to reject a file.
     */
    public function setParseValidator(?Closure $validator = null): self
    {
        $this->parseValidator = $validator;
        $this->cache = []; // force re-parse
        return $this;
    }

    // =========================================================================
    // 9. File list / tree
    // =========================================================================

    /**
     * Parse files and build a nested tree.
     *
     * Result is cached until info is invalidated or the validator changes.
     *
     * @return array{
     *   total_size: int,
     *   count: int,
     *   files: list<array{path: string, size: int}>,
     *   fileTree: array
     * }
     */
    public function parse(): array
    {
        if (isset($this->cache['parsed']) && is_array($this->cache['parsed'])) {
            return $this->cache['parsed'];
        }

        $protocol = $this->getProtocol();
        $info     = $this->data['info'];

        // Reject empty / relative / path-traversal components.
        $validatePath = static function (array $paths): void {
            if ($paths === []) {
                error(__('Torrent File - Torrent file path is empty.'), 'warning');
            }

            foreach ($paths as $part) {
                if (
                    !is_string($part)
                    || $part === ''
                    || $part === '.'
                    || $part === '..'
                    || str_contains($part, '/')
                    || str_contains($part, '\\')
                    || preg_match('/[\x00-\x1F\x7F]/', $part)
                ) {
                    error(__('Torrent File - Invalid torrent file path.'), 'warning');
                }
            }
        };

        // Shared helper: validate, optionally run the external validator, append.
        $addFile = function (array &$files, array $paths, int $size) use ($validatePath): void {
            if ($size < 0) {
                error(__('Torrent File - Invalid negative file size.'), 'warning');
            }

            $validatePath($paths);

            if ($this->parseValidator instanceof Closure) {
                ($this->parseValidator)(end($paths), $paths);
            }

            $files[] = [
                'path' => implode('/', $paths),
                'size' => $size,
            ];
        };

        // ---------------------------------------------------------------------
        // V1 file list (also used for the v1 side of hybrid)
        // ---------------------------------------------------------------------
        $v1Files = [];
        $v1Tree  = [];

        if ($protocol === self::PROTOCOL_V1 || $protocol === self::PROTOCOL_HYBRID) {
            // pieces must be a multiple of 20 bytes (SHA-1 hashes).
            if (
                !isset($info['pieces'])
                || !is_string($info['pieces'])
                || strlen($info['pieces']) % 20 !== 0
            ) {
                error(__('Torrent File - Invalid torrent pieces data.'), 'warning');
            }

            if ($this->getFileMode() === self::FILEMODE_SINGLE) {
                $size = $info['length'] ?? null;
                if (!is_int($size) || $size < 0) {
                    error(__('Torrent File - Invalid single-file torrent length.'), 'warning');
                }

                $name = $this->getName();
                $addFile($v1Files, [$name], $size);
                $v1Tree[$name] = $size;
            } else {
                if (!isset($info['files']) || !is_array($info['files'])) {
                    error(__('Torrent File - Torrent file list is missing.'), 'warning');
                }
                if ($info['files'] === []) {
                    error(__('Torrent File - Torrent file list is empty.'), 'warning');
                }

                foreach ($info['files'] as $file) {
                    if (!is_array($file)) {
                        error(__('Torrent File - Invalid torrent file entry.'), 'warning');
                    }

                    $length = $file['length'] ?? null;
                    // Prefer UTF-8 path when present.
                    $paths  = $file['path.utf-8'] ?? $file['path'] ?? null;

                    if (
                        !is_int($length)
                        || $length < 0
                        || !is_array($paths)
                        || $paths === []
                    ) {
                        error(__('Torrent File - Invalid torrent file details.'), 'warning');
                    }

                    $paths = array_values($paths);
                    $addFile($v1Files, $paths, $length);

                    // Build nested tree: dir → dir → filename => size
                    $leaf   = array_pop($paths);
                    $parent = &$v1Tree;

                    foreach ($paths as $part) {
                        if (!isset($parent[$part]) || !is_array($parent[$part])) {
                            $parent[$part] = [];
                        }
                        $parent = &$parent[$part];
                    }

                    if (array_key_exists($leaf, $parent)) {
                        error(__('Torrent File - Duplicate torrent file path.'), 'warning');
                    }

                    $parent[$leaf] = $length;
                    unset($parent);
                }
            }
        }

        // ---------------------------------------------------------------------
        // V2 file tree (also used for the v2 side of hybrid)
        // ---------------------------------------------------------------------
        $v2Files = [];
        $v2Tree  = [];

        if ($protocol === self::PROTOCOL_V2 || $protocol === self::PROTOCOL_HYBRID) {
            $tree = $info['file tree'] ?? null;
            if (!is_array($tree) || $tree === []) {
                error(__('Torrent File - Torrent v2 file tree is missing or empty.'), 'warning');
            }

            $pieceLayers = $this->data['piece layers'] ?? [];
            if (!is_array($pieceLayers)) {
                error(__('Torrent File - Invalid torrent piece layers.'), 'warning');
            }

            /**
             * Recursive walk of the v2 file tree.
             *
             * A file node is marked by an empty-string key ('').
             * Directory nodes map names → child nodes.
             *
             * @return array|int Nested tree (dirs) or file length (leaf)
             */
            $walk = function (array $node, array $paths = []) use (
                &$walk,
                &$v2Files,
                $pieceLayers,
                $addFile
            ): array|int {
                // Empty key '' marks a file node.
                if (array_key_exists('', $node)) {
                    if (count($node) !== 1) {
                        error(__('Torrent File - Invalid v2 file tree entry.'), 'warning');
                    }

                    $file = $node[''];
                    if (!is_array($file)) {
                        error(__('Torrent File - Invalid v2 file entry.'), 'warning');
                    }

                    $length = $file['length'] ?? null;
                    if (!is_int($length) || $length < 0) {
                        error(__('Torrent File - Invalid v2 file length.'), 'warning');
                    }

                    // Files larger than one piece must have a valid piece layer.
                    if ($length > $this->getPieceLength()) {
                        $root = $file['pieces root'] ?? null;
                        if (
                            !is_string($root)
                            || strlen($root) !== 32
                            || !array_key_exists($root, $pieceLayers)
                            || !is_string($pieceLayers[$root])
                            || strlen($pieceLayers[$root]) === 0
                            || strlen($pieceLayers[$root]) % 32 !== 0
                        ) {
                            error(__('Torrent File - Missing or invalid v2 piece layer.'), 'warning');
                        }
                    }

                    $addFile($v2Files, $paths, $length);
                    return $length;
                }

                // Directory node.
                $result = [];

                foreach ($node as $name => $child) {
                    if ((!is_string($name) && !is_int($name)) || !is_array($child)) {
                        error(__('Torrent File - Invalid v2 file tree node.'), 'warning');
                    }

                    $name = (string) $name;

                    if (
                        $name === ''
                        || $name === '.'
                        || $name === '..'
                        || str_contains($name, '/')
                        || str_contains($name, '\\')
                        || preg_match('/[\x00-\x1F\x7F]/', $name)
                    ) {
                        error(__('Torrent File - Invalid v2 file tree path.'), 'warning');
                    }

                    if (array_key_exists($name, $result)) {
                        error(__('Torrent File - Duplicate v2 file tree entry.'), 'warning');
                    }

                    $result[$name] = $walk($child, array_merge($paths, [$name]));
                }

                if ($result === []) {
                    error(__('Torrent File - Empty v2 directory.'), 'warning');
                }

                return $result;
            };

            $v2Tree = $walk($tree);
            if (!is_array($v2Tree)) {
                error(__('Torrent File - Invalid v2 root file tree.'), 'warning');
            }
        }

        // ---------------------------------------------------------------------
        // Hybrid consistency — v1 and v2 file lists must match
        // ---------------------------------------------------------------------
        if ($protocol === self::PROTOCOL_HYBRID) {
            $normalise = static function (array $files): array {
                $result = [];
                foreach ($files as $file) {
                    $path = $file['path'];
                    $size = $file['size'];
                    if (array_key_exists($path, $result)) {
                        error(__('Torrent File - Duplicate hybrid torrent file path.'), 'warning');
                    }
                    $result[$path] = $size;
                }
                ksort($result, SORT_STRING);
                return $result;
            };

            if ($normalise($v1Files) !== $normalise($v2Files)) {
                error(__('Torrent File - Hybrid torrent v1 and v2 file lists do not match.'), 'warning');
            }
        }

        // ---------------------------------------------------------------------
        // Select final list (prefer v1 representation for hybrid)
        // ---------------------------------------------------------------------
        if ($protocol === self::PROTOCOL_V2) {
            $files    = $v2Files;
            $fileTree = $v2Tree;
        } else {
            $files    = $v1Files;
            $fileTree = $v1Tree;
        }

        if ($files === []) {
            error(__('Torrent File - Torrent contains no files.'), 'warning');
        }

        // Multi-file: wrap tree under the torrent name.
        if ($this->getFileMode() === self::FILEMODE_MULTI) {
            $fileTree = [$this->getName() => $fileTree];
        }

        $totalSize = 0;
        foreach ($files as $file) {
            $totalSize += $file['size'];
        }

        return $this->cache['parsed'] = [
            'total_size' => $totalSize,
            'count'      => count($files),
            'files'      => $files,
            'fileTree'   => $fileTree,
        ];
    }

    public function getSize(): int
    {
        return $this->parse()['total_size'];
    }

    public function getFileCount(): int
    {
        return $this->parse()['count'];
    }

    /**
     * @return list<array{path: string, size: int}>
     */
    public function getFileList(): array
    {
        return $this->parse()['files'];
    }

    /**
     * @return array<string, mixed>
     */
    public function getFileTree(): array
    {
        return $this->parse()['fileTree'];
    }

    /**
     * Drop memoised parse / protocol results (info bytes are kept).
     */
    public function cleanCache(): self
    {
        $this->cache = [];
        return $this;
    }

    /**
     * Strip non-standard root and info fields.
     *
     * Warning: cleaning info fields changes the info hash.
     */
    public function clean(): self
    {
        return $this->cleanRootFields()->cleanInfoFields();
    }
}