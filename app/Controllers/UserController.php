<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\RateLimit;
use App\Core\Validator;
use App\Core\View;
use App\Models\ActivityLogModel;
use App\Models\UserModel;

/**
 * UserController — CRUD pengguna (Modul 7) + profil sendiri.
 */
class UserController
{
    private UserModel $model;
    private ActivityLogModel $log;

    public function __construct()
    {
        $this->model = new UserModel();
        $this->log   = new ActivityLogModel();
    }

    // ── Daftar Pengguna ──────────────────────────────────────────────────

    public function index(): void
    {
        Auth::require(['admin']);

        $search  = trim($_GET['q'] ?? '');
        $page    = max(1, (int)($_GET['hal'] ?? 1));
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;

        $users = $this->model->findAll($perPage, $offset, $search);
        $total = $this->model->count($search);
        $pages = (int)ceil($total / $perPage);

        View::render('users/index', compact('users', 'search', 'page', 'pages', 'total'), 'Pengguna');
    }

    // ── Tambah Pengguna ──────────────────────────────────────────────────

    public function create(): void
    {
        Auth::require(['admin']);
        View::render('users/form', ['action' => 'tambah', 'old' => [], 'errors' => []], 'Tambah Pengguna');
    }

    public function store(): void
    {
        Auth::require(['admin']);
        Csrf::requireValid();

        $v = new Validator($_POST);
        $v->required('username',  'Username')
          ->minLength('username', 3, 'Username')
          ->maxLength('username', 50, 'Username')
          ->required('password',  'Password')
          ->minLength('password', 8, 'Password')
          ->required('name',  'Nama Lengkap')
          ->maxLength('name', 100, 'Nama Lengkap')
          ->required('email', 'Email')
          ->email('email', 'Email')
          ->required('role',  'Peran')
          ->inList('role', ['admin','laboran','dosen','kepala_lab','pelapor'], 'Peran')
          ->unique('username', 'users', 'username', null, 'Username')
          ->unique('email',    'users', 'email',    null, 'Email');

        if ($v->fails()) {
            View::render('users/form', [
                'action' => 'tambah',
                'old'    => $_POST,
                'errors' => $v->errors(),
            ], 'Tambah Pengguna');
            return;
        }

        $id = $this->model->create($_POST);
        $this->log->log(Auth::id(), 'create_user', "Buat pengguna ID={$id}, username={$_POST['username']}", RateLimit::clientIp());

        View::redirect('/pengguna', ['success' => 'Pengguna berhasil ditambahkan.']);
    }

    // ── Edit Pengguna ────────────────────────────────────────────────────

    public function edit(): void
    {
        Auth::require(['admin']);

        $id   = (int)($_GET['id'] ?? 0);
        $user = $this->model->findById($id);
        if (!$user) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        View::render('users/form', [
            'action'  => 'edit',
            'userRow' => $user,
            'old'     => $user,
            'errors'  => [],
        ], 'Edit Pengguna');
    }

    public function update(): void
    {
        Auth::require(['admin']);
        Csrf::requireValid();

        $id   = (int)($_POST['id'] ?? 0);
        $user = $this->model->findById($id);
        if (!$user) {
            View::redirect('/pengguna', ['error' => 'Pengguna tidak ditemukan.']);
            return;
        }

        $v = new Validator($_POST);
        $v->required('name',  'Nama Lengkap')
          ->maxLength('name', 100, 'Nama Lengkap')
          ->required('email', 'Email')
          ->email('email', 'Email')
          ->required('role',  'Peran')
          ->inList('role', ['admin','laboran','dosen','kepala_lab','pelapor'], 'Peran')
          ->unique('email', 'users', 'email', $id, 'Email');

        // Password opsional, validasi hanya jika diisi
        if (!empty($_POST['password'])) {
            $v->minLength('password', 8, 'Password');
        }

        if ($v->fails()) {
            View::render('users/form', [
                'action'  => 'edit',
                'userRow' => $user,
                'old'     => $_POST,
                'errors'  => $v->errors(),
            ], 'Edit Pengguna');
            return;
        }

        $this->model->update($id, $_POST);
        $this->log->log(Auth::id(), 'update_user', "Edit pengguna ID={$id}", RateLimit::clientIp());

        View::redirect('/pengguna', ['success' => 'Pengguna berhasil diperbarui.']);
    }

    // ── Hapus / Nonaktifkan ──────────────────────────────────────────────

    public function destroy(): void
    {
        Auth::require(['admin']);
        Csrf::requireValid();

        $id = (int)($_POST['id'] ?? 0);

        // Lindungi akun admin sendiri dari penghapusan
        if ($id === Auth::id()) {
            View::redirect('/pengguna', ['error' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
            return;
        }

        $user = $this->model->findById($id);
        if (!$user) {
            View::redirect('/pengguna', ['error' => 'Pengguna tidak ditemukan.']);
            return;
        }

        // Soft delete: nonaktifkan, bukan hapus fisik (menjaga integritas log)
        $this->model->deactivate($id);
        $this->log->log(Auth::id(), 'deactivate_user', "Nonaktifkan pengguna ID={$id}, username={$user['username']}", RateLimit::clientIp());

        View::redirect('/pengguna', ['success' => 'Pengguna berhasil dinonaktifkan.']);
    }

    // ── Profil Sendiri ───────────────────────────────────────────────────

    public function profile(): void
    {
        Auth::require();
        $user = $this->model->findById(Auth::id());
        View::render('users/profile', [
            'userRow' => $user,
            'old'     => $user,
            'errors'  => [],
        ], 'Profil Saya');
    }

    public function updateProfile(): void
    {
        Auth::require();
        Csrf::requireValid();

        $id = Auth::id();
        $v  = new Validator($_POST);
        $v->required('name',  'Nama Lengkap')
          ->maxLength('name', 100, 'Nama Lengkap')
          ->required('email', 'Email')
          ->email('email', 'Email')
          ->unique('email', 'users', 'email', $id, 'Email');

        if (!empty($_POST['password'])) {
            $v->minLength('password', 8, 'Password');
        }

        $user = $this->model->findById($id);

        if ($v->fails()) {
            View::render('users/profile', [
                'userRow' => $user,
                'old'     => $_POST,
                'errors'  => $v->errors(),
            ], 'Profil Saya');
            return;
        }

        $this->model->updateProfile($id, $_POST);

        // Perbarui data di session
        $_SESSION['user']['name']  = $_POST['name'];
        $_SESSION['user']['email'] = $_POST['email'];

        $this->log->log($id, 'update_profile', 'Perbarui profil sendiri', RateLimit::clientIp());

        View::redirect('/pengguna/profil', ['success' => 'Profil berhasil diperbarui.']);
    }
}
