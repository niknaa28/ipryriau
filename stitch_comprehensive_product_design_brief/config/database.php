<?php
declare(strict_types=1);

/**
 * PDO Database Connection — XAMPP MySQL / MariaDB
 */

define('DB_HOST', getenv('IPRY_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('IPRY_DB_PORT') ?: '3306');
define('DB_NAME', getenv('IPRY_DB_NAME') ?: 'ipry_riau');
define('DB_USER', getenv('IPRY_DB_USER') ?: 'root');
define('DB_PASS', getenv('IPRY_DB_PASS') !== false ? (string) getenv('IPRY_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance with strict prepared statements.
 *
 * @throws RuntimeException When the database connection fails.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET time_zone = '+07:00'");
        return $pdo;
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        throw new RuntimeException('Koneksi ke database MySQL/MariaDB gagal. Pastikan layanan MySQL di XAMPP aktif dan database sudah di-import.');
    }
}
