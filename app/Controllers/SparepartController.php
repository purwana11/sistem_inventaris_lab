<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\RateLimit;
use App\Core\Validator;
use App\Core\View;
use App\Models\ActivityLogModel;
use App\Models\SparepartModel;

/**
 * SparepartController — Modul 9 Stok Sparepart.
 */
class SparepartController
{
    private SparepartModel $model;
    private ActivityLogModel $log;

    public function __construct()
    {
        $this->model = new SparepartModel();
        $this->log   = new ActivityLogModel();
    }

    public function index(): void
    {
        Auth::require(['admin', 'laboran', 'kepala_lab']);

        $search  = trim($_GET['q'] ?? '');
        $lowOnly = !empty($_GET['low']);
        $page    = max(1, (int)($_GET['hal'] ?? 1));
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;

        $spareparts = $this->model->paginate($perPage, $offset, $search, $lowOnly);
        $total      = $this->model->count($search, $lowOnly);
        $pages      = (int)ceil($total / $perPage);
        $lowCount   = count($this->model->lowStock());

        View::render('spareparts/index', compact(
            'spareparts', 'total', 'page', 'pages', 'search', 'lowOnly', 'lowCount'
        ), 'Stok Sparepart');
    }

    public function show(): void
    {
        Auth::require(['admin', 'laboran', 'kepala_lab']);

        $id        = (int)($_GET['id'] ?? 0);
        $sparepart = $this->model->findById($id);
        if (!$sparepart) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        $transactions = $this->model->transactions($id);
        View::render('spareparts/show', compact('sparepart', 'transactions'), 'Sparepart — ' . $sparepart['code']);
    }

    public function create(): void
    {
        Auth::require(['admin', 'laboran']);
        View::render('spareparts/form', [
            'action' => 'tambah',
            'old'    => ['unit' => 'pcs', 'stock' => 0, 'min_stock' => 1, 'unit_price' => 0],
            'errors' => [],
        ], 'Tambah Sparepart');
    }

    public function store(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $v = new Validator($_POST);
        $v->required('code', 'Kode')
          ->maxLength('code', 50, 'Kode')
          ->unique('code', 'spareparts', 'code', null, 'Kode')
          ->required('name', 'Nama Sparepart')
          ->maxLength('name', 150, 'Nama Sparepart')
          ->required('unit', 'Satuan')
          ->integer('stock', 'Stok Awal')
          ->min('stock', 0, 'Stok Awal')
          ->integer('min_stock', 'Batas Minimum')
          ->min('min_stock', 0, 'Batas Minimum')
          ->numeric('unit_price', 'Harga Satuan')
          ->min('unit_price', 0, 'Harga Satuan');

        if ($v->fails()) {
            View::render('spareparts/form', [
                'action' => 'tambah',
                'old'    => $_POST,
                'errors' => $v->errors(),
            ], 'Tambah Sparepart');
            return;
        }

        $data = $_POST;
        $data['user_id'] = Auth::id();
        $id = $this->model->create($data);
        $this->log->log(Auth::id(), 'create_sparepart', "Tambah sparepart ID={$id}, kode={$_POST['code']}", RateLimit::clientIp());

        View::redirect('/sparepart', ['success' => 'Sparepart berhasil ditambahkan.']);
    }

    public function edit(): void
    {
        Auth::require(['admin', 'laboran']);

        $id        = (int)($_GET['id'] ?? 0);
        $sparepart = $this->model->findById($id);
        if (!$sparepart) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        View::render('spareparts/form', [
            'action'       => 'edit',
            'sparepartRow' => $sparepart,
            'old'          => $sparepart,
            'errors'       => [],
        ], 'Edit Sparepart');
    }

    public function update(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id        = (int)($_POST['id'] ?? 0);
        $sparepart = $this->model->findById($id);
        if (!$sparepart) {
            View::redirect('/sparepart', ['error' => 'Sparepart tidak ditemukan.']);
            return;
        }

        $v = new Validator($_POST);
        $v->required('code', 'Kode')
          ->maxLength('code', 50, 'Kode')
          ->unique('code', 'spareparts', 'code', $id, 'Kode')
          ->required('name', 'Nama Sparepart')
          ->maxLength('name', 150, 'Nama Sparepart')
          ->required('unit', 'Satuan')
          ->integer('min_stock', 'Batas Minimum')
          ->min('min_stock', 0, 'Batas Minimum')
          ->numeric('unit_price', 'Harga Satuan')
          ->min('unit_price', 0, 'Harga Satuan');

        if ($v->fails()) {
            View::render('spareparts/form', [
                'action'       => 'edit',
                'sparepartRow' => $sparepart,
                'old'          => $_POST,
                'errors'       => $v->errors(),
            ], 'Edit Sparepart');
            return;
        }

        $this->model->update($id, $_POST);
        $this->log->log(Auth::id(), 'update_sparepart', "Edit sparepart ID={$id}, kode={$_POST['code']}", RateLimit::clientIp());

        View::redirect('/sparepart', ['success' => 'Sparepart berhasil diperbarui.']);
    }

    public function destroy(): void
    {
        Auth::require(['admin']);
        Csrf::requireValid();

        $id        = (int)($_POST['id'] ?? 0);
        $sparepart = $this->model->findById($id);
        if (!$sparepart) {
            View::redirect('/sparepart', ['error' => 'Sparepart tidak ditemukan.']);
            return;
        }

        if ($this->model->hasUsage($id)) {
            View::redirect('/sparepart', ['error' => 'Sparepart tidak dapat dihapus karena sudah memiliki riwayat transaksi/pemeliharaan.']);
            return;
        }

        $this->model->delete($id);
        $this->log->log(Auth::id(), 'delete_sparepart', "Hapus sparepart ID={$id}, kode={$sparepart['code']}", RateLimit::clientIp());

        View::redirect('/sparepart', ['success' => 'Sparepart berhasil dihapus.']);
    }

    public function transaction(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id   = (int)($_POST['sparepart_id'] ?? 0);
        $type = $_POST['type'] ?? '';
        $qty  = (int)($_POST['quantity'] ?? 0);
        $ref  = trim($_POST['reference'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if (!in_array($type, SparepartModel::TX_TYPES, true)) {
            View::redirect('/sparepart/detail?id=' . $id, ['error' => 'Jenis transaksi tidak valid.']);
            return;
        }

        try {
            $this->model->recordTransaction($id, $type, $qty, Auth::id(), $ref, $notes);
            $this->log->log(Auth::id(), 'sparepart_tx', "Transaksi {$type} sparepart ID={$id}, jumlah={$qty}", RateLimit::clientIp());
            View::redirect('/sparepart/detail?id=' . $id, ['success' => 'Transaksi stok berhasil dicatat.']);
        } catch (\RuntimeException $e) {
            View::redirect('/sparepart/detail?id=' . $id, ['error' => $e->getMessage()]);
        }
    }
}
