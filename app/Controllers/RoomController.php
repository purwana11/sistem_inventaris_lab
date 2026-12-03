<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\RateLimit;
use App\Core\Validator;
use App\Core\View;
use App\Models\ActivityLogModel;
use App\Models\RoomModel;

/**
 * RoomController — CRUD ruangan (admin & laboran).
 */
class RoomController
{
    private RoomModel $model;
    private ActivityLogModel $log;

    public function __construct()
    {
        $this->model = new RoomModel();
        $this->log   = new ActivityLogModel();
    }

    public function index(): void
    {
        Auth::require(['admin', 'laboran']);

        $search  = trim($_GET['q'] ?? '');
        $page    = max(1, (int)($_GET['hal'] ?? 1));
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;

        $rooms = $this->model->paginate($perPage, $offset, $search);
        $total = $this->model->count($search);
        $pages = (int)ceil($total / $perPage);

        View::render('rooms/index', compact('rooms', 'search', 'page', 'pages', 'total'), 'Ruangan');
    }

    public function create(): void
    {
        Auth::require(['admin', 'laboran']);
        View::render('rooms/form', ['action' => 'tambah', 'old' => [], 'errors' => []], 'Tambah Ruangan');
    }

    public function store(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $v = new Validator($_POST);
        $v->required('code', 'Kode Ruangan')
          ->maxLength('code', 20, 'Kode Ruangan')
          ->required('name', 'Nama Ruangan')
          ->maxLength('name', 100, 'Nama Ruangan')
          ->integer('capacity', 'Kapasitas')
          ->min('capacity', 0, 'Kapasitas')
          ->unique('code', 'rooms', 'code', null, 'Kode Ruangan');

        if ($v->fails()) {
            View::render('rooms/form', [
                'action' => 'tambah',
                'old'    => $_POST,
                'errors' => $v->errors(),
            ], 'Tambah Ruangan');
            return;
        }

        $id = $this->model->create($_POST);
        $this->log->log(Auth::id(), 'create_room', "Buat ruangan ID={$id}, kode={$_POST['code']}", RateLimit::clientIp());

        View::redirect('/ruangan', ['success' => 'Ruangan berhasil ditambahkan.']);
    }

    public function edit(): void
    {
        Auth::require(['admin', 'laboran']);

        $id   = (int)($_GET['id'] ?? 0);
        $room = $this->model->findById($id);
        if (!$room) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        View::render('rooms/form', [
            'action'  => 'edit',
            'roomRow' => $room,
            'old'     => $room,
            'errors'  => [],
        ], 'Edit Ruangan');
    }

    public function update(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id   = (int)($_POST['id'] ?? 0);
        $room = $this->model->findById($id);
        if (!$room) {
            View::redirect('/ruangan', ['error' => 'Ruangan tidak ditemukan.']);
            return;
        }

        $v = new Validator($_POST);
        $v->required('code', 'Kode Ruangan')
          ->maxLength('code', 20, 'Kode Ruangan')
          ->required('name', 'Nama Ruangan')
          ->maxLength('name', 100, 'Nama Ruangan')
          ->integer('capacity', 'Kapasitas')
          ->min('capacity', 0, 'Kapasitas')
          ->unique('code', 'rooms', 'code', $id, 'Kode Ruangan');

        if ($v->fails()) {
            View::render('rooms/form', [
                'action'  => 'edit',
                'roomRow' => $room,
                'old'     => $_POST,
                'errors'  => $v->errors(),
            ], 'Edit Ruangan');
            return;
        }

        $this->model->update($id, $_POST);
        $this->log->log(Auth::id(), 'update_room', "Edit ruangan ID={$id}", RateLimit::clientIp());

        View::redirect('/ruangan', ['success' => 'Ruangan berhasil diperbarui.']);
    }

    public function destroy(): void
    {
        Auth::require(['admin']);
        Csrf::requireValid();

        $id = (int)($_POST['id'] ?? 0);

        if ($this->model->hasAssets($id)) {
            View::redirect('/ruangan', ['error' => 'Ruangan tidak dapat dihapus karena masih memiliki aset terdaftar.']);
            return;
        }

        $room = $this->model->findById($id);
        $this->model->delete($id);
        $this->log->log(Auth::id(), 'delete_room', "Hapus ruangan ID={$id}, kode={$room['code']}", RateLimit::clientIp());

        View::redirect('/ruangan', ['success' => 'Ruangan berhasil dihapus.']);
    }
}
