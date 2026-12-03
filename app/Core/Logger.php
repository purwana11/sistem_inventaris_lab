<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Logger — tulis pesan ke file log.
 * Detail error TIDAK pernah ditampilkan ke pengguna.
 */
class Logger
{
    public static function error(string $message): void
    {
        self::write('ERROR', $message);
    }

    public static function info(string $message): void
    {
        self::write('INFO', $message);
    }

    public static function warning(string $message): void
    {
        self::write('WARNING', $message);
    }

    private static function write(string $level, string $message): void
    {
        $logPath = APP_CONFIG['app']['log_path'] ?? BASE_PATH . '/storage/logs/app.log';
        $dir     = dirname($logPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $line = sprintf("[%s] [%s] %s\n", date('Y-m-d H:i:s'), $level, $message);
        file_put_contents($logPath, $line, FILE_APPEND | LOCK_EX);
    }
}
