<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Auth — manajemen sesi dan otorisasi.
 *
 * Peran yang tersedia: admin, laboran, dosen, kepala_lab, pelapor
 */
class Auth
{
    /** Login: simpan data user ke session, regenerate ID */
    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'       => $user['id'],
            'username' => $user['username'],
            'name'     => $user['name'],
            'role'     => $user['role'],
            'email'    => $user['email'],
        ];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_at']  = time();
    }

    /** Logout: hapus session sepenuhnya */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }

    public static function check(): bool
    {
        return !empty($_SESSION['logged_in']);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    public static function hasRole(array $roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    /**
     * Wajib dipanggil di setiap controller/aksi yang butuh autentikasi.
     * Jika tidak login → redirect ke halaman login.
     * Jika login tapi peran tidak sesuai → halaman 403.
     *
     * @param string[] $roles Kosong = hanya butuh login; isi = butuh salah satu peran
     */
    public static function require(array $roles = []): void
    {
        if (!self::check()) {
            self::redirectToLogin();
        }

        if (!empty($roles) && !self::hasRole($roles)) {
            http_response_code(403);
            require APP_PATH . '/Views/errors/403.php';
            exit;
        }
    }

    private static function redirectToLogin(): never
    {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . APP_URL . '/login');
        exit;
    }

    /** Semua peran kecuali pelapor bisa akses dashboard */
    public static function canAccessDashboard(): bool
    {
        return self::hasRole(['admin', 'laboran', 'dosen', 'kepala_lab']);
    }
}
