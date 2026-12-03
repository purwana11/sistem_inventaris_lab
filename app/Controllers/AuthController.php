<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\RateLimit;
use App\Core\Validator;
use App\Core\View;
use App\Models\ActivityLogModel;
use App\Models\UserModel;

/**
 * AuthController — login dan logout.
 */
class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            View::redirect('/dashboard');
        }
        View::render('auth/login', [], 'Masuk — SIMLAB', 'auth');
    }

    public function login(): void
    {
        if (Auth::check()) {
            View::redirect('/dashboard');
        }

        Csrf::requireValid();

        $ip = RateLimit::clientIp();
        if (!RateLimit::check('login', $ip)) {
            View::render('auth/login', [
                'error' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam beberapa menit.',
            ], 'Masuk — SIMLAB', 'auth');
            return;
        }

        $v = new Validator($_POST);
        $v->required('username', 'Username')
          ->required('password', 'Password');

        if ($v->fails()) {
            View::render('auth/login', [
                'errors' => $v->errors(),
                'old'    => $_POST,
            ], 'Masuk — SIMLAB', 'auth');
            return;
        }

        $userModel = new UserModel();
        $user = $userModel->findByUsername(trim($_POST['username']));

        if (!$user || !password_verify($_POST['password'], $user['password'])) {
            View::render('auth/login', [
                'error' => 'Username atau password salah.',
                'old'   => $_POST,
            ], 'Masuk — SIMLAB', 'auth');
            return;
        }

        if (!(bool)$user['is_active']) {
            View::render('auth/login', [
                'error' => 'Akun Anda telah dinonaktifkan. Hubungi administrator.',
            ], 'Masuk — SIMLAB', 'auth');
            return;
        }

        // Login berhasil
        Auth::login($user);
        Csrf::regenerate();

        // Catat aktivitas
        $logModel = new ActivityLogModel();
        $logModel->log(Auth::id(), 'login', 'Login berhasil oleh ' . $user['username'], $ip);

        $defaultRedirect = ($user['role'] === 'pelapor') ? '/laporan-kerusakan' : '/dashboard';
        $redirect = $_SESSION['redirect_after_login'] ?? $defaultRedirect;
        unset($_SESSION['redirect_after_login']);

        View::redirect($redirect);
    }

    public function logout(): void
    {
        if (Auth::check()) {
            $logModel = new ActivityLogModel();
            $logModel->log(Auth::id(), 'logout', 'Logout oleh ' . (Auth::user()['username'] ?? ''), RateLimit::clientIp());
        }
        Auth::logout();
        View::redirect('/login', ['success' => 'Anda telah keluar dari sistem.']);
    }
}
