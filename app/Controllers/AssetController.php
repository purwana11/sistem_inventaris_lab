<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\RateLimit;
use App\Core\Validator;
use App\Core\View;
use App\Models\ActivityLogModel;
use App\Models\AssetModel;
use App\Models\MaintenanceModel;
use App\Models\RoomModel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * AssetController — Modul 2 Inventaris.
 *
 * Hak akses:
 *   - admin, laboran : CRUD penuh
 *   - dosen, kepala_lab : hanya lihat
 */
class AssetController
{
    private AssetModel $model;
    private RoomModel  $rooms;
    private ActivityLogModel $log;

    public function __construct()
    {
        $this->model = new AssetModel();
        $this->rooms = new RoomModel();
        $this->log   = new ActivityLogModel();
    }

    // ── Daftar ───────────────────────────────────────────────────────────

    public function index(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab']);

        $filters = [
            'q'         => trim($_GET['q'] ?? ''),
            'room_id'   => (int)($_GET['room_id'] ?? 0) ?: null,
            'category'  => $_GET['category'] ?? '',
            'condition' => $_GET['condition'] ?? '',
            'status'    => $_GET['status'] ?? '',
        ];

        $page    = max(1, (int)($_GET['hal'] ?? 1));
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;

        $assets = $this->model->paginate($perPage, $offset, $filters);
        $total  = $this->model->count($filters);
        $pages  = (int)ceil($total / $perPage);
        $rooms  = $this->rooms->findAll(true);

        View::render('assets/index', compact(
            'assets', 'total', 'page', 'pages', 'filters', 'rooms'
        ), 'Inventaris Perangkat');
    }

    // ── Denah Lab ────────────────────────────────────────────────────────

    public function layout(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab']);

        $rooms        = $this->rooms->findAll(true);
        $roomId       = (int)($_GET['room_id'] ?? ($rooms[0]['id'] ?? 0));
        $selectedRoom = $roomId > 0 ? $this->rooms->findById($roomId) : null;
        $assets       = $roomId > 0 ? $this->model->findAll(['room_id' => $roomId, 'status' => 'aktif']) : [];

        $gridAssets   = [];
        $unplaced     = [];
        $maxX         = 4;
        $maxY         = 4;

        foreach ($assets as $a) {
            if ($a['layout_x'] !== null && $a['layout_y'] !== null && (int)$a['layout_x'] > 0 && (int)$a['layout_y'] > 0) {
                $x = (int)$a['layout_x'];
                $y = (int)$a['layout_y'];
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
                $gridAssets[$y][$x][] = $a;
            } else {
                $unplaced[] = $a;
            }
        }

        View::render('assets/layout', compact(
            'rooms', 'roomId', 'selectedRoom', 'gridAssets', 'unplaced', 'maxX', 'maxY'
        ), 'Denah Lab');
    }

    // ── Detail ───────────────────────────────────────────────────────────

    public function show(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab']);

        $id    = (int)($_GET['id'] ?? 0);
        $asset = $this->model->findById($id);

        if (!$asset) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        $maintModel         = new MaintenanceModel();
        $maintenanceHistory = $maintModel->historyByAsset($id);
        $repairs6m          = $maintModel->countRecentRepairs($id, 6);

        View::render('assets/show', compact('asset', 'maintenanceHistory', 'repairs6m'), 'Detail — ' . $asset['code']);
    }

    // ── Tambah ───────────────────────────────────────────────────────────

    public function create(): void
    {
        Auth::require(['admin', 'laboran']);
        $rooms = $this->rooms->findAll(true);
        View::render('assets/form', [
            'action' => 'tambah',
            'old'    => ['condition' => 'baik', 'status' => 'aktif'],
            'errors' => [],
            'rooms'  => $rooms,
        ], 'Tambah Aset');
    }

    public function store(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $v = $this->validate($_POST);
        if ($v->fails()) {
            View::render('assets/form', [
                'action' => 'tambah',
                'old'    => $_POST,
                'errors' => $v->errors(),
                'rooms'  => $this->rooms->findAll(true),
            ], 'Tambah Aset');
            return;
        }

        $id = $this->model->create($_POST);
        $this->log->log(Auth::id(), 'create_asset', "Buat aset ID={$id}, kode={$_POST['code']}", RateLimit::clientIp());

        View::redirect('/inventaris', ['success' => 'Aset berhasil ditambahkan.']);
    }

    // ── Edit ─────────────────────────────────────────────────────────────

    public function edit(): void
    {
        Auth::require(['admin', 'laboran']);

        $id    = (int)($_GET['id'] ?? 0);
        $asset = $this->model->findById($id);
        if (!$asset) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        View::render('assets/form', [
            'action'   => 'edit',
            'assetRow' => $asset,
            'old'      => $asset,
            'errors'   => [],
            'rooms'    => $this->rooms->findAll(true),
        ], 'Edit Aset');
    }

    public function update(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id    = (int)($_POST['id'] ?? 0);
        $asset = $this->model->findById($id);
        if (!$asset) {
            View::redirect('/inventaris', ['error' => 'Aset tidak ditemukan.']);
            return;
        }

        $v = $this->validate($_POST, $id);
        if ($v->fails()) {
            View::render('assets/form', [
                'action'   => 'edit',
                'assetRow' => $asset,
                'old'      => $_POST,
                'errors'   => $v->errors(),
                'rooms'    => $this->rooms->findAll(true),
            ], 'Edit Aset');
            return;
        }

        $oldCondition = $asset['condition'];
        $this->model->update($id, $_POST);

        // Catat perubahan kondisi sebagai log penting
        if ($oldCondition !== $_POST['condition']) {
            $this->log->log(Auth::id(), 'asset_condition_change',
                "Aset {$asset['code']}: kondisi {$oldCondition} → {$_POST['condition']}",
                RateLimit::clientIp()
            );
        }
        $this->log->log(Auth::id(), 'update_asset', "Edit aset ID={$id}, kode={$asset['code']}", RateLimit::clientIp());

        View::redirect('/inventaris', ['success' => 'Aset berhasil diperbarui.']);
    }

    // ── Hapus (soft) ──────────────────────────────────────────────────────

    public function destroy(): void
    {
        Auth::require(['admin']);
        Csrf::requireValid();

        $id    = (int)($_POST['id'] ?? 0);
        $asset = $this->model->findById($id);
        if (!$asset) {
            View::redirect('/inventaris', ['error' => 'Aset tidak ditemukan.']);
            return;
        }

        // Soft delete: status & condition → 'dihapus'
        $this->model->softDelete($id);
        $this->log->log(Auth::id(), 'delete_asset', "Hapus (soft) aset ID={$id}, kode={$asset['code']}", RateLimit::clientIp());

        View::redirect('/inventaris', ['success' => 'Aset berhasil dihapus (dinonaktifkan).']);
    }

    // ── Ekspor Excel ──────────────────────────────────────────────────────

    public function exportExcel(): void
    {
        Auth::require(['admin', 'laboran']);

        $filters = [
            'q'         => trim($_GET['q'] ?? ''),
            'room_id'   => (int)($_GET['room_id'] ?? 0) ?: null,
            'category'  => $_GET['category'] ?? '',
            'condition' => $_GET['condition'] ?? '',
        ];

        $assets = $this->model->findAll($filters);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Inventaris');

        // Header
        $headers = [
            'A' => 'Kode',
            'B' => 'Nama',
            'C' => 'Kategori',
            'D' => 'Merek',
            'E' => 'Model',
            'F' => 'No. Seri',
            'G' => 'Prosesor',
            'H' => 'RAM',
            'I' => 'Penyimpanan',
            'J' => 'OS',
            'K' => 'Ruangan',
            'L' => 'No. Meja',
            'M' => 'Tgl Beli',
            'N' => 'Akhir Garansi',
            'O' => 'Kondisi',
            'P' => 'Status',
            'Q' => 'Keterangan',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue($col . '1', $label);
        }

        // Style header
        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1e3a5f']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A1:Q1')->applyFromArray($headerStyle);

        // Data
        $row = 2;
        foreach ($assets as $a) {
            $sheet->setCellValue('A' . $row, $a['code']);
            $sheet->setCellValue('B' . $row, $a['name']);
            $sheet->setCellValue('C' . $row, $a['category']);
            $sheet->setCellValue('D' . $row, $a['brand'] ?? '');
            $sheet->setCellValue('E' . $row, $a['model'] ?? '');
            $sheet->setCellValue('F' . $row, $a['serial_number'] ?? '');
            $sheet->setCellValue('G' . $row, $a['processor'] ?? '');
            $sheet->setCellValue('H' . $row, $a['ram'] ?? '');
            $sheet->setCellValue('I' . $row, $a['storage'] ?? '');
            $sheet->setCellValue('J' . $row, $a['os'] ?? '');
            $sheet->setCellValue('K' . $row, $a['room_name'] ?? '');
            $sheet->setCellValue('L' . $row, $a['desk_number'] ?? '');
            $sheet->setCellValue('M' . $row, $a['purchase_date'] ?? '');
            $sheet->setCellValue('N' . $row, $a['warranty_end'] ?? '');
            $sheet->setCellValue('O' . $row, $a['condition']);
            $sheet->setCellValue('P' . $row, $a['status']);
            $sheet->setCellValue('Q' . $row, $a['notes'] ?? '');
            $row++;
        }

        // Auto-size kolom
        foreach (array_keys($headers) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Output
        $filename = 'Inventaris_SIMLAB_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    // ── Validasi ─────────────────────────────────────────────────────────

    private function validate(array $data, ?int $excludeId = null): Validator
    {
        $v = new Validator($data);
        $v->required('code',     'Kode Inventaris')
          ->maxLength('code', 50, 'Kode Inventaris')
          ->unique('code', 'assets', 'code', $excludeId, 'Kode Inventaris')
          ->required('name',     'Nama Perangkat')
          ->maxLength('name', 150, 'Nama Perangkat')
          ->required('category', 'Kategori')
          ->inList('category', AssetModel::CATEGORIES, 'Kategori')
          ->required('condition','Kondisi')
          ->inList('condition', AssetModel::CONDITIONS, 'Kondisi')
          ->inList('status',    AssetModel::STATUSES,   'Status')
          ->date('purchase_date', 'Tanggal Pembelian')
          ->date('warranty_end',  'Tanggal Akhir Garansi');

        if (!empty($data['room_id'])) {
            $v->integer('room_id', 'Ruangan');
        }

        return $v;
    }
}
