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
use App\Models\RoomModel;
use App\Models\SoftwareModel;

/**
 * SoftwareController — Modul 6 Manajemen Perangkat Lunak.
 */
class SoftwareController
{
    private SoftwareModel $model;
    private AssetModel $assets;
    private RoomModel $rooms;
    private ActivityLogModel $log;

    public function __construct()
    {
        $this->model  = new SoftwareModel();
        $this->assets = new AssetModel();
        $this->rooms  = new RoomModel();
        $this->log    = new ActivityLogModel();
    }

    public function index(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab']);
        $search    = trim($_GET['q'] ?? '');
        $softwares = $this->model->findAll($search);
        View::render('software/index', compact('softwares', 'search'), 'Manajemen Perangkat Lunak');
    }

    public function create(): void
    {
        Auth::require(['admin', 'laboran']);
        View::render('software/form', [
            'action' => 'tambah',
            'old'    => ['license_type' => 'freeware'],
            'errors' => [],
        ], 'Tambah Software');
    }

    public function store(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $v = $this->validateSoftware($_POST);
        if ($v->fails()) {
            View::render('software/form', [
                'action' => 'tambah',
                'old'    => $_POST,
                'errors' => $v->errors(),
            ], 'Tambah Software');
            return;
        }

        $id = $this->model->create($_POST);
        $this->log->log(Auth::id(), 'create_software', "Tambah software ID={$id}, nama={$_POST['name']}", RateLimit::clientIp());
        View::redirect('/software', ['success' => 'Software berhasil ditambahkan.']);
    }

    public function edit(): void
    {
        Auth::require(['admin', 'laboran']);
        $id  = (int)($_GET['id'] ?? 0);
        $row = $this->model->findById($id);
        if (!$row) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }
        View::render('software/form', [
            'action'      => 'edit',
            'softwareRow' => $row,
            'old'         => $row,
            'errors'      => [],
        ], 'Edit Software');
    }

    public function update(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id  = (int)($_POST['id'] ?? 0);
        $row = $this->model->findById($id);
        if (!$row) {
            View::redirect('/software', ['error' => 'Software tidak ditemukan.']);
            return;
        }

        $v = $this->validateSoftware($_POST);
        if ($v->fails()) {
            View::render('software/form', [
                'action'      => 'edit',
                'softwareRow' => $row,
                'old'         => $_POST,
                'errors'      => $v->errors(),
            ], 'Edit Software');
            return;
        }

        $this->model->update($id, $_POST);
        $this->log->log(Auth::id(), 'update_software', "Edit software ID={$id}", RateLimit::clientIp());
        View::redirect('/software', ['success' => 'Software berhasil diperbarui.']);
    }

    public function destroy(): void
    {
        Auth::require(['admin']);
        Csrf::requireValid();

        $id = (int)($_POST['id'] ?? 0);
        if ($this->model->isUsed($id)) {
            View::redirect('/software', ['error' => 'Software tidak dapat dihapus karena masih digunakan di checklist atau kebutuhan mata kuliah.']);
            return;
        }

        $this->model->delete($id);
        $this->log->log(Auth::id(), 'delete_software', "Hapus software ID={$id}", RateLimit::clientIp());
        View::redirect('/software', ['success' => 'Software berhasil dihapus.']);
    }

    // ── Mata Kuliah & Kebutuhan Software ─────────────────────────────────

    public function courses(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab']);
        $courses      = $this->model->allCourses();
        $softwares    = $this->model->findAll();
        $requirements = $this->model->allRequirements();
        View::render('software/courses', compact('courses', 'softwares', 'requirements'), 'Kebutuhan Software Mata Kuliah');
    }

    public function storeCourse(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $v = new Validator($_POST);
        $v->required('code', 'Kode MK')
          ->maxLength('code', 20, 'Kode MK')
          ->unique('code', 'courses', 'code', null, 'Kode MK')
          ->required('name', 'Nama Mata Kuliah')
          ->maxLength('name', 150, 'Nama Mata Kuliah');

        if ($v->fails()) {
            View::redirect('/software/mata-kuliah', ['error' => implode(' ', $v->allErrors())]);
            return;
        }

        $this->model->createCourse($_POST);
        View::redirect('/software/mata-kuliah', ['success' => 'Mata kuliah berhasil ditambahkan.']);
    }

    public function saveRequirement(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $courseId   = (int)($_POST['course_id'] ?? 0);
        $softwareId = (int)($_POST['software_id'] ?? 0);
        if ($courseId <= 0 || $softwareId <= 0) {
            View::redirect('/software/mata-kuliah', ['error' => 'Pilih mata kuliah dan software.']);
            return;
        }

        $this->model->addRequirement($courseId, $softwareId, trim($_POST['notes'] ?? ''));
        View::redirect('/software/mata-kuliah', ['success' => 'Kebutuhan software mata kuliah disimpan.']);
    }

    public function deleteRequirement(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $this->model->deleteRequirement((int)($_POST['id'] ?? 0));
        View::redirect('/software/mata-kuliah', ['success' => 'Kebutuhan software dihapus.']);
    }

    // ── Checklist Software Per Komputer & Aksi Massal ────────────────────

    public function checklist(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab']);

        $rooms     = $this->rooms->findAll(true);
        $roomId    = (int)($_GET['room_id'] ?? 0) ?: null;
        $computers = $this->assets->findAll([
            'room_id' => $roomId,
            'status'  => 'aktif',
        ]);
        // Filter hanya PC/laptop untuk checklist software
        $computers = array_values(array_filter($computers, fn($a) => in_array($a['category'], ['pc', 'laptop'], true)));

        $assetId       = (int)($_GET['asset_id'] ?? ($computers[0]['id'] ?? 0));
        $selectedAsset = $assetId > 0 ? $this->assets->findById($assetId) : null;
        $checklist     = $selectedAsset ? $this->model->assetChecklist($assetId) : [];
        $softwares     = $this->model->findAll();

        View::render('software/checklist', compact(
            'rooms', 'roomId', 'computers', 'selectedAsset', 'checklist', 'softwares'
        ), 'Checklist Software Komputer');
    }

    public function saveChecklist(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $assetId = (int)($_POST['asset_id'] ?? 0);
        $roomId  = (int)($_POST['room_id'] ?? 0);
        $statuses = $_POST['install_status'] ?? [];
        $versions = $_POST['installed_version'] ?? [];
        $dates    = $_POST['install_date'] ?? [];
        $notes    = $_POST['notes'] ?? [];

        if ($assetId <= 0 || !is_array($statuses)) {
            View::redirect('/software/checklist', ['error' => 'Data checklist tidak valid.']);
            return;
        }

        foreach ($statuses as $swId => $status) {
            if (!in_array($status, SoftwareModel::INSTALL_STATUSES, true)) {
                continue;
            }
            $this->model->upsertAssetSoftware(
                $assetId,
                (int)$swId,
                $status,
                trim((string)($versions[$swId] ?? '')),
                trim((string)($dates[$swId] ?? '')),
                trim((string)($notes[$swId] ?? ''))
            );
        }

        $this->log->log(Auth::id(), 'update_software_checklist', "Update checklist software aset ID={$assetId}", RateLimit::clientIp());
        $qs = http_build_query(array_filter(['room_id' => $roomId, 'asset_id' => $assetId]));
        View::redirect('/software/checklist?' . $qs, ['success' => 'Checklist software berhasil disimpan.']);
    }

    public function bulkInstallRoom(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $roomId     = (int)($_POST['room_id'] ?? 0);
        $softwareId = (int)($_POST['software_id'] ?? 0);
        $version    = trim($_POST['installed_version'] ?? '');

        if ($roomId <= 0 || $softwareId <= 0) {
            View::redirect('/software/checklist', ['error' => 'Pilih ruangan dan software untuk aksi massal.']);
            return;
        }

        $count = $this->model->bulkMarkInstalledForRoom($roomId, $softwareId, $version);
        $this->log->log(Auth::id(), 'bulk_software_install', "Tandai software ID={$softwareId} terpasang pada {$count} PC di ruang ID={$roomId}", RateLimit::clientIp());

        View::redirect('/software/checklist?room_id=' . $roomId, [
            'success' => "Berhasil menandai software terpasang pada {$count} komputer di ruangan tersebut.",
        ]);
    }

    // ── PC Belum Memenuhi Kebutuhan Praktikum ────────────────────────────

    public function unmetComputers(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab']);

        $courses  = $this->model->allCourses();
        $rooms    = $this->rooms->findAll(true);
        $courseId = (int)($_GET['course_id'] ?? ($courses[0]['id'] ?? 0));
        $roomId   = (int)($_GET['room_id'] ?? 0) ?: null;

        $unmet = $courseId > 0 ? $this->model->unmetComputers($courseId, $roomId) : [];

        View::render('software/unmet', compact('courses', 'rooms', 'courseId', 'roomId', 'unmet'), 'PC Belum Memenuhi Kebutuhan Praktikum');
    }

    private function validateSoftware(array $data): Validator
    {
        $v = new Validator($data);
        $v->required('name', 'Nama Software')
          ->maxLength('name', 150, 'Nama Software')
          ->required('license_type', 'Jenis Lisensi')
          ->inList('license_type', SoftwareModel::LICENSE_TYPES, 'Jenis Lisensi')
          ->date('license_expiry', 'Tanggal Kedaluwarsa Lisensi');
        return $v;
    }
}
