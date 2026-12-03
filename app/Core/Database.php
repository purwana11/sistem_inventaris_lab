<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/**
 * Database — PDO singleton.
 * Semua query wajib memakai prepared statements.
 */
class Database
{
    private static ?PDO $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $cfg = APP_CONFIG['db'];
            $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['name']};charset={$cfg['charset']}";

            try {
                self::$instance = new PDO($dsn, $cfg['user'], $cfg['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                ]);
            } catch (PDOException $e) {
                Logger::error('Koneksi database gagal: ' . $e->getMessage());
                http_response_code(500);
                // Pesan umum ke pengguna; detail hanya ke log
                exit('Terjadi kesalahan sistem. Silakan coba beberapa saat lagi.');
            }
        }

        return self::$instance;
    }

    /** Mencegah instansiasi dan kloning */
    private function __construct() {}
    private function __clone() {}
}
