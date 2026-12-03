<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Csrf — generate dan validasi token CSRF.
 * Token disimpan di session dan wajib ada di setiap form POST.
 */
class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    /** Ambil (atau buat) token CSRF untuk session saat ini */
    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    /** Render hidden input untuk disematkan di form */
    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8')
            . '">';
    }

    /** Validasi token dari POST; return false jika tidak cocok */
    public static function validate(): bool
    {
        $submitted = $_POST['_csrf_token'] ?? '';
        return hash_equals(self::token(), $submitted);
    }

    /**
     * Validasi dan langsung abort 403 jika gagal.
     * Panggil di awal setiap action yang menerima POST.
     */
    public static function requireValid(): void
    {
        if (!self::validate()) {
            http_response_code(403);
            exit('Token CSRF tidak valid. Silakan muat ulang halaman dan coba lagi.');
        }
    }

    /** Putar ulang token setelah form diproses (opsional, keamanan ekstra) */
    public static function regenerate(): void
    {
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
    }
}
