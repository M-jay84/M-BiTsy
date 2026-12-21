<?php

declare(strict_types=1);

namespace Backend\Libs;

use PDO;
use PDOException;
use PDOStatement;

defined('RUNAPP') or exit('No direct access');

/**
 * M-BiTsy · © 2027 M-Jay
 * Licence: M-BFAL 1.0 · https://github.com/M-jay84/M-Bitsy
 * 
 * Shared PDO connection and query helpers.
 *
 * Usage:
 *   $row  = DB::run('SELECT * FROM users WHERE id = ?', [$id])->fetch();
 *   $rows = DB::run('SELECT * FROM users')->fetchAll();
 *   $id   = DB::lastInsertId();
 *
 * Connection failures are logged and a short message is shown.
 * Query failures are logged, then re-thrown for the global exception handler.
 */
class DB
{
    private static ?PDO $instance = null;

    // Prevent direct construction / cloning / unserialise.
    private function __construct() {}
    private function __clone() {}

    public function __wakeup(): void
    {
        throw new \RuntimeException('DB cannot be unserialized');
    }

    // =========================================================================
    // 1. Connection
    // =========================================================================

    /**
     * Single shared PDO instance (lazy connect).
     */
    public static function instance(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $host = DB_HOST;
        $name = DB_NAME;
        $user = DB_USER;
        $pass = DB_PASS;
        $char = DB_CHAR;

        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $host, $name, $char);

        try {
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            self::logError('Connection failed', $e->getMessage());
            http_response_code(500);

            if (!empty($GLOBALS['MBITSY_ERROR_TESTING'])) {
                $message = $e->getMessage();
                exit("Database connection failed: $message");
            }

            exit('Database temporarily unavailable. Please try again later.');
        }

        return self::$instance;
    }

    // =========================================================================
    // 2. Query helpers
    // =========================================================================

    /**
     * Run a SQL statement.
     *
     * @param string      $sql  SQL with optional ? placeholders
     * @param list<mixed> $args Bound parameters
     */
    public static function run(string $sql, array $args = []): PDOStatement
    {
        try {
            if ($args === []) {
                $stmt = self::instance()->query($sql);

                if ($stmt === false) {
                    throw new PDOException('Query failed');
                }

                return $stmt;
            }

            $stmt = self::instance()->prepare($sql);
            $stmt->execute($args);

            return $stmt;
        } catch (PDOException $e) {
            self::logQueryError($sql, $args, $e);
            throw $e; // Let the global exception handler show the red page.
        }
    }

    /**
     * Proxy other PDO methods: lastInsertId(), beginTransaction(), commit(), etc.
     *
     * @param list<mixed> $args
     */
    public static function __callStatic(string $method, array $args): mixed
    {
        $pdo = self::instance();

        if (!method_exists($pdo, $method)) {
            throw new \BadMethodCallException('PDO::' . $method . ' does not exist');
        }

        return $pdo->$method(...$args);
    }

    // =========================================================================
    // 3. Logging
    // =========================================================================

    /**
     * Log a failed query with caller file/line and sanitised params.
     *
     * @param list<mixed> $args
     */
    private static function logQueryError(string $sql, array $args, PDOException $e): void
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 12);

        $file = 'unknown';
        $line = 0;

        // Skip frames inside this class so the log points at the real caller.
        foreach ($trace as $frame) {
            if (!isset($frame['file'])) {
                continue;
            }

            if (str_contains(str_replace('\\', '/', $frame['file']), '/DB.php')) {
                continue;
            }

            $file = $frame['file'];
            $line = (int) ($frame['line'] ?? 0);
            break;
        }

        // Truncate long strings so the log stays readable.
        $safeArgs = array_map(static function (mixed $value): mixed {
            if (is_string($value) && strlen($value) > 200) {
                return substr($value, 0, 200) . '... [truncated]';
            }

            if ($value === null) {
                return 'NULL';
            }

            if (is_bool($value)) {
                return $value ? 'true' : 'false';
            }

            return $value;
        }, $args);

        $message = sprintf(
            "[%s] SQL ERROR\nMessage : %s\nFile    : %s:%d\nSQL     : %s\nParams  : %s\n----------------------------------------\n",
            date('Y-m-d H:i:s'),
            $e->getMessage(),
            $file,
            $line,
            $sql,
            json_encode($safeArgs, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)
        );

        self::writeLog($message);
    }

    private static function logError(string $title, string $details): void
    {
        $message = sprintf(
            "[%s] %s\n%s\n----------------------------------------\n",
            date('Y-m-d H:i:s'),
            $title,
            $details
        );

        self::writeLog($message);
    }

    private static function writeLog(string $message): void
    {
        $dir = (string) LOG_PATH;

        if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
            error_log($message);
            return;
        }

        $logFile = rtrim($dir, "/\\") . '/db_errors.log';

        if (@error_log($message, 3, $logFile) === false) {
            error_log($message);
        }
    }

    // =========================================================================
    // 4. Settings cache
    // =========================================================================

    /**
     * Load website settings.
     *
     * Reads the PHP cache when available.
     * Otherwise loads settings from the database and creates the cache.
     */
    public static function loadSettings(string $cacheFile): array
    {
        // Fast path: existing cache.
        if (is_file($cacheFile)) {
            $settings = require $cacheFile;

            if (is_array($settings)) {
                return $settings;
            }
        }

        // Slow path: load from database and rebuild cache.
        $rows = self::run(
            'SELECT name, value, type FROM settings'
        )->fetchAll(PDO::FETCH_ASSOC);

        $settings = [];

        foreach ($rows as $row) {
            $name  = $row['name'];
            $value = $row['value'];

            $settings[$name] = match ($row['type']) {
                'bool'  => in_array(strtolower((string) $value), ['1', 'true'], true),
                'int'   => (int) $value,
                'float' => (float) $value,
                'array' => json_decode((string) $value, true, 512, JSON_THROW_ON_ERROR),
                default => (string) $value,
            };
        }

        $directory = dirname($cacheFile);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        // Atomic write via temp file + rename.
        $tempFile = tempnam($directory, 'settings_');

        if ($tempFile !== false) {
            $content = "<?php\n"
                     . "declare(strict_types=1);\n"
                     . "defined('RUNAPP') or exit('No direct access');\n"
                     . 'return ' . var_export($settings, true) . ";\n";

            if (file_put_contents($tempFile, $content, LOCK_EX) !== false) {
                if (!rename($tempFile, $cacheFile)) {
                    unlink($tempFile);
                }
            } else {
                unlink($tempFile);
            }
        }

        return $settings;
    }

    /**
     * Rebuild settings cache after an administrator saves settings.
     */
    public static function rebuildSettingsCache(string $cacheFile): void
    {
        if (is_file($cacheFile)) {
            unlink($cacheFile);
        }

        self::loadSettings($cacheFile);
    }

    /**
     * Load the canonical default settings array from a PHP file.
     */
    public static function loadDefaultSettings(string $defaultsFile): array
    {
        if (!is_file($defaultsFile)) {
            error('Defaults file not found: ' . $defaultsFile);
        }

        $defaults = require $defaultsFile;

        if (!is_array($defaults)) {
            error('Defaults file must return an array');
        }

        return $defaults;
    }

    /**
     * Convert a PHP value into the string stored in settings.value
     * according to the column type.
     */
    public static function valueToStorage(mixed $value, string $type): string
    {
        return match ($type) {
            'bool'  => $value ? '1' : '0',
            'int'   => (string) (int) $value,
            'float' => (string) (float) $value,
            'array' => json_encode(
                $value,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            ),
            default => (string) $value,
        };
    }
}