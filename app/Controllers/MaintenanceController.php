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
use App\Models\DamageReportModel;
use App\Models\MaintenanceModel;
use App\Models\RoomModel;
use App\Models\SparepartModel;
use App\Models\UserModel;

/**
 * MaintenanceController — Modul 5 Pemeliharaan dan Perbaikan.
 */
class MaintenanceController
{
    private MaintenanceModel $model;
    private AssetModel $assets;
    private RoomModel $rooms;
    private SparepartModel $spareparts;
    private DamageReportModel $reports;
    private UserModel $users;
    private ActivityLogModel $log;

    public function __construct()
    {
        $this->model      = new MaintenanceModel();
        $this->assets     = new AssetModel();
        $this->rooms      = new RoomModel();
        $this->spareparts = new SparepartModel();
        $this->reports    = new DamageReportModel();
        $this->users      = new UserModel();
        $this->log        = new ActivityLogModel();
    }

    // ── Halaman Utama (Jadwal + Catatan Tindakan) ────────────────────────

    public function index(): void
    {
        Auth::require(['admin', 'laboran', 'kepala_lab']);

        $filters = [
            'asset_id' => (int)($_GET['asset_id'] ?? 0) ?: null,
            'type'     => $_GET['type'] ?? '',
            'result'   => $_GET['result'] ?? '',
        ];

        $page    = max(1, (int)($_GET['hal'] ?? 1));
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;

        $schedules = $this->model->allSchedules();
        $logs      = $this->model->paginateLogs($perPage, $offset, $filters);
        $totalLogs = $this->model->countLogs($filters);
        $pages     = (int)ceil($totalLogs / $perPage);
        $assetList = $this->assets->findAll(['status' => 'aktif']);

        View::render('maintenance/index', compact(
            'schedules', 'logs', 'totalLogs', 'page', 'pages', 'filters', 'assetList'
        ), 'Pemeliharaan & Perbaikan');
    }

    // ── Jadwal Pemeliharaan ──────────────────────────────────────────────

    public function createSchedule(): void
    {
        Auth::require(['admin', 'laboran']);
        View::render('maintenance/schedule_form', [
            'action'   => 'tambah',
            'old'      => ['scheduled_at' => date('Y-m-d'), 'status' => 'terjadwal', 'officer_id' => Auth::id()],
            'errors'   => [],
            'rooms'    => $this->rooms->findAll(true),
            'officers' => $this->technicians(),
        ], 'Tambah Jadwal Pemeliharaan');
    }

    public function storeSchedule(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $v = new Validator($_POST);
        $v->required('title', 'Judul Jadwal')
          ->maxLength('title', 200, 'Judul Jadwal')
          ->required('scheduled_at', 'Tanggal Jadwal')
          ->date('scheduled_at', 'Tanggal Jadwal')
          ->inList('status', MaintenanceModel::SCHEDULE_STATUSES, 'Status');

        if ($v->fails()) {
            View::render('maintenance/schedule_form', [
                'action'   => 'tambah',
                'old'      => $_POST,
                'errors'   => $v->errors(),
                'rooms'    => $this->rooms->findAll(true),
                'officers' => $this->technicians(),
            ], 'Tambah Jadwal Pemeliharaan');
            return;
        }

        $data = $_POST;
        $data['created_by'] = Auth::id();
        $id = $this->model->createSchedule($data);
        $this->log->log(Auth::id(), 'create_maint_schedule', "Buat jadwal pemeliharaan ID={$id}", RateLimit::clientIp());

        View::redirect('/pemeliharaan', ['success' => 'Jadwal pemeliharaan berhasil ditambahkan.']);
    }

    public function editSchedule(): void
    {
        Auth::require(['admin', 'laboran']);

        $id       = (int)($_GET['id'] ?? 0);
        $schedule = $this->model->findSchedule($id);
        if (!$schedule) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        View::render('maintenance/schedule_form', [
            'action'      => 'edit',
            'scheduleRow' => $schedule,
            'old'         => $schedule,
            'errors'      => [],
            'rooms'       => $this->rooms->findAll(true),
            'officers'    => $this->technicians(),
        ], 'Edit Jadwal Pemeliharaan');
    }

    public function updateSchedule(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id       = (int)($_POST['id'] ?? 0);
        $schedule = $this->model->findSchedule($id);
        if (!$schedule) {
            View::redirect('/pemeliharaan', ['error' => 'Jadwal tidak ditemukan.']);
            return;
        }

        $v = new Validator($_POST);
        $v->required('title', 'Judul Jadwal')
          ->maxLength('title', 200, 'Judul Jadwal')
          ->required('scheduled_at', 'Tanggal Jadwal')
          ->date('scheduled_at', 'Tanggal Jadwal')
          ->required('status', 'Status')
          ->inList('status', MaintenanceModel::SCHEDULE_STATUSES, 'Status');

        if ($v->fails()) {
            View::render('maintenance/schedule_form', [
                'action'      => 'edit',
                'scheduleRow' => $schedule,
                'old'         => $_POST,
                'errors'      => $v->errors(),
                'rooms'       => $this->rooms->findAll(true),
                'officers'    => $this->technicians(),
            ], 'Edit Jadwal Pemeliharaan');
            return;
        }

        $this->model->updateSchedule($id, $_POST);
        $this->log->log(Auth::id(), 'update_maint_schedule', "Edit jadwal pemeliharaan ID={$id}", RateLimit::clientIp());

        View::redirect('/pemeliharaan', ['success' => 'Jadwal pemeliharaan berhasil diperbarui.']);
    }

    public function destroySchedule(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id = (int)($_POST['id'] ?? 0);
        $this->model->deleteSchedule($id);
        $this->log->log(Auth::id(), 'delete_maint_schedule', "Hapus jadwal pemeliharaan ID={$id}", RateLimit::clientIp());

        View::redirect('/pemeliharaan', ['success' => 'Jadwal pemeliharaan berhasil dihapus.']);
    }

    // ── Catatan Tindakan Pemeliharaan ────────────────────────────────────

    public function showLog(): void
    {
        Auth::require(['admin', 'laboran', 'kepala_lab']);

        $id  = (int)($_GET['id'] ?? 0);
        $log = $this->model->findLog($id);
        if (!$log) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        $usedParts    = $this->model->logSpareparts($id);
        $repairs6m    = $this->model->countRecentRepairs((int)$log['asset_id'], 6);

        View::render('maintenance/log_show', compact('log', 'usedParts', 'repairs6m'), 'Detail Pemeliharaan #' . $id);
    }

    public function createLog(): void
    {
        Auth::require(['admin', 'laboran']);

        $old = [
            'asset_id'         => (int)($_GET['asset_id'] ?? 0) ?: '',
            'damage_report_id' => (int)($_GET['damage_report_id'] ?? 0) ?: '',
            'schedule_id'      => (int)($_GET['schedule_id'] ?? 0) ?: '',
            'maintenance_date' => date('Y-m-d'),
            'technician_id'    => Auth::id(),
            'cost'             => 0,
            'result'           => 'berhasil',
            'type'             => !empty($_GET['damage_report_id']) ? 'perbaikan' : 'pemeriksaan_berkala',
        ];

        View::render('maintenance/log_form', $this->logFormData('tambah', $old, [], []), 'Catat Pemeliharaan / Perbaikan');
    }

    public function storeLog(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $v = $this->validateLog($_POST);
        $parts = $this->parsePartsFromPost();

        if ($v->fails()) {
            View::render('maintenance/log_form', $this->logFormData('tambah', $_POST, $v->errors(), $parts), 'Catat Pemeliharaan / Perbaikan');
            return;
        }

        try {
            $resolveTicket = !empty($_POST['resolve_ticket']);
            $id = $this->model->createLog($_POST, $parts, Auth::id(), $resolveTicket);
            $this->log->log(Auth::id(), 'create_maint_log', "Buat catatan pemeliharaan ID={$id}", RateLimit::clientIp());
            View::redirect('/pemeliharaan/catatan/detail?id=' . $id, ['success' => 'Catatan pemeliharaan berhasil disimpan.']);
        } catch (\RuntimeException $e) {
            View::render('maintenance/log_form', $this->logFormData('tambah', $_POST, ['stock' => [$e->getMessage()]], $parts), 'Catat Pemeliharaan / Perbaikan');
        }
    }

    public function editLog(): void
    {
        Auth::require(['admin', 'laboran']);

        $id  = (int)($_GET['id'] ?? 0);
        $row = $this->model->findLog($id);
        if (!$row) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        $usedParts = $this->model->logSpareparts($id);
        $parts     = array_map(fn($p) => ['sparepart_id' => $p['sparepart_id'], 'quantity' => $p['quantity']], $usedParts);

        $data = $this->logFormData('edit', $row, [], $parts);
        $data['logRow'] = $row;
        View::render('maintenance/log_form', $data, 'Edit Catatan Pemeliharaan #' . $id);
    }

    public function updateLog(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id  = (int)($_POST['id'] ?? 0);
        $row = $this->model->findLog($id);
        if (!$row) {
            View::redirect('/pemeliharaan', ['error' => 'Catatan pemeliharaan tidak ditemukan.']);
            return;
        }

        $v     = $this->validateLog($_POST);
        $parts = $this->parsePartsFromPost();

        if ($v->fails()) {
            $data = $this->logFormData('edit', $_POST, $v->errors(), $parts);
            $data['logRow'] = $row;
            View::render('maintenance/log_form', $data, 'Edit Catatan Pemeliharaan #' . $id);
            return;
        }

        try {
            $resolveTicket = !empty($_POST['resolve_ticket']);
            $this->model->updateLog($id, $_POST, $parts, Auth::id(), $resolveTicket);
            $this->log->log(Auth::id(), 'update_maint_log', "Edit catatan pemeliharaan ID={$id}", RateLimit::clientIp());
            View::redirect('/pemeliharaan/catatan/detail?id=' . $id, ['success' => 'Catatan pemeliharaan berhasil diperbarui.']);
        } catch (\RuntimeException $e) {
            $data = $this->logFormData('edit', $_POST, ['stock' => [$e->getMessage()]], $parts);
            $data['logRow'] = $row;
            View::render('maintenance/log_form', $data, 'Edit Catatan Pemeliharaan #' . $id);
        }
    }

    public function destroyLog(): void
    {
        Auth::require(['admin']);
        Csrf::requireValid();

        $id = (int)($_POST['id'] ?? 0);
        $this->model->deleteLog($id, Auth::id());
        $this->log->log(Auth::id(), 'delete_maint_log', "Hapus catatan pemeliharaan ID={$id}", RateLimit::clientIp());

        View::redirect('/pemeliharaan', ['success' => 'Catatan pemeliharaan dihapus dan stok sparepart dikembalikan.']);
    }

    private function validateLog(array $data): Validator
    {
        $v = new Validator($data);
        $v->required('asset_id', 'Perangkat')
          ->integer('asset_id', 'Perangkat')
          ->required('type', 'Jenis Tindakan')
          ->inList('type', MaintenanceModel::LOG_TYPES, 'Jenis Tindakan')
          ->required('maintenance_date', 'Tanggal')
          ->date('maintenance_date', 'Tanggal')
          ->required('description', 'Tindakan yang Dilakukan')
          ->required('result', 'Hasil')
          ->inList('result', MaintenanceModel::LOG_RESULTS, 'Hasil')
          ->numeric('cost', 'Biaya')
          ->min('cost', 0, 'Biaya');
        return $v;
    }

    private function parsePartsFromPost(): array
    {
        $spIds = $_POST['sparepart_id'] ?? [];
        $qtys  = $_POST['qty'] ?? [];
        $parts = [];
        if (is_array($spIds) && is_array($qtys)) {
            foreach ($spIds as $idx => $spId) {
                $sp  = (int)$spId;
                $qty = (int)($qtys[$idx] ?? 0);
                if ($sp > 0 && $qty > 0) {
                    $parts[] = ['sparepart_id' => $sp, 'quantity' => $qty];
                }
            }
        }
        return $parts;
    }

    private function logFormData(string $action, array $old, array $errors, array $selectedParts): array
    {
        return [
            'action'        => $action,
            'old'           => $old,
            'errors'        => $errors,
            'selectedParts' => $selectedParts,
            'assets'        => $this->assets->findAll(['status' => 'aktif']),
            'schedules'     => $this->model->allSchedules(),
            'openReports'   => $this->reports->findOpen(),
            'spareparts'    => $this->spareparts->findAll(),
            'technicians'   => $this->technicians(),
        ];
    }

    private function technicians(): array
    {
        $all = $this->users->findAll(200, 0);
        return array_values(array_filter($all, fn($u) => in_array($u['role'], ['admin', 'laboran'], true) && $u['is_active']));
    }
}
