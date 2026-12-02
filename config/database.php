<?php
/**
 * Database Configuration & PDO Singleton (MySQL 8.0+ InnoDB utf8mb4)
 */

final class Database
{
    private static ?PDO $instance = null;

    public static function config(): array
    {
        $localOverride = __DIR__ . '/database.local.php';
        $defaults = [
            'host'     => getenv('DB_HOST') ?: '127.0.0.1',
            'port'     => (int)(getenv('DB_PORT') ?: 3306),
            'dbname'   => getenv('DB_NAME') ?: 'aptikom_directory',
            'username' => getenv('DB_USER') ?: 'root',
            'password' => getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '1234567890',
            'charset'  => 'utf8mb4',
        ];

        if (is_file($localOverride)) {
            $custom = require $localOverride;
            if (is_array($custom)) {
                return array_merge($defaults, $custom);
            }
        }

        return $defaults;
    }

    public static function connection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $cfg = self::config();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['dbname'],
            $cfg['charset']
        );

        self::$instance = new PDO($dsn, $cfg['username'], $cfg['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);

        self::$instance->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        self::$instance->exec("SET time_zone = '+07:00'");

        return self::$instance;
    }

    /**
     * Create a fresh independent PDO connection (used for concurrency testing).
     */
    public static function newConnection(): PDO
    {
        $cfg = self::config();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['dbname'],
            $cfg['charset']
        );

        $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);

        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("SET time_zone = '+07:00'");

        return $pdo;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }
}
