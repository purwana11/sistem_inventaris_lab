<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * RateLimit — pembatasan percobaan berbasis IP dan kunci aksi.
 * Disimpan di tabel `rate_limits` di database.
 */
class RateLimit
{
    /**
     * Periksa dan catat percobaan.
     *
     * @param string $action  Nama aksi, misal 'login' atau 'public_report'
     * @param string $ip      IP address pengguna
     * @return bool           true = masih diizinkan, false = terkena limit
     */
    public static function check(string $action, string $ip): bool
    {
        $cfg     = APP_CONFIG['rate_limit'][$action] ?? ['attempts' => 5, 'window' => 300];
        $db      = Database::getInstance();
        $now     = time();
        $window  = $now - $cfg['window'];

        // Hapus entri lama
        $db->prepare("DELETE FROM rate_limits WHERE action = ? AND ip_address = ? AND created_at < ?")
           ->execute([$action, $ip, $window]);

        // Hitung percobaan dalam jendela waktu
        $stmt = $db->prepare("SELECT COUNT(*) FROM rate_limits WHERE action = ? AND ip_address = ?");
        $stmt->execute([$action, $ip]);
        $count = (int)$stmt->fetchColumn();

        if ($count >= $cfg['attempts']) {
            return false; // terkena limit
        }

        // Catat percobaan baru
        $db->prepare("INSERT INTO rate_limits (action, ip_address, created_at) VALUES (?, ?, ?)")
           ->execute([$action, $ip, $now]);

        return true;
    }

    public static function clientIp(): string
    {
        // Ambil IP terpercaya (tidak dari header yang bisa dimanipulasi)
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
