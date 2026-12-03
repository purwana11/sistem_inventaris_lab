<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\RateLimit;
use App\Core\Uploader;
use App\Core\Validator;
use App\Core\View;
use App\Models\ActivityLogModel;
use App\Models\AssetModel;
use App\Models\DamageReportModel;

/**
 * DamageReportController — Modul 4 Pelaporan Kerusakan.
 */
class DamageReportController
{
    private DamageReportModel $model;
    private AssetModel $assets;
    private ActivityLogModel $log;

    public function __construct()
    {
        $this->model  = new DamageReportModel();
        $this->assets = new AssetModel();
        $this->log    = new ActivityLogModel();
    }

    // ── Daftar Laporan (Login) ───────────────────────────────────────────

    public function index(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab', 'pelapor']);

        $role    = Auth::role();
        $filters = [
            'q'        => trim($_GET['q'] ?? ''),
            'status'   => $_GET['status'] ?? '',
            'priority' => $_GET['priority'] ?? '',
            'category' => $_GET['category'] ?? '',
        ];

        // Dosen dan pelapor hanya melihat laporan miliknya sendiri
        if (in_array($role, ['dosen', 'pelapor'], true)) {
            $filters['reporter_id'] = Auth::id();
        }

        $page    = max(1, (int)($_GET['hal'] ?? 1));
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;

        $reports = $this->model->paginate($perPage, $offset, $filters);
        $total   = $this->model->count($filters);
        $pages   = (int)ceil($total / $perPage);

        View::render('reports/index', compact('reports', 'total', 'page', 'pages', 'filters'), 'Laporan Kerusakan');
    }

    // ── Detail Laporan (Login) ───────────────────────────────────────────

    public function show(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab', 'pelapor']);

        $id     = (int)($_GET['id'] ?? 0);
        $report = $this->model->findById($id);
        if (!$report) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        // Dosen/pelapor hanya boleh lihat laporan miliknya
        if (in_array(Auth::role(), ['dosen', 'pelapor'], true) && (int)$report['reporter_id'] !== Auth::id()) {
            http_response_code(403);
            require APP_PATH . '/Views/errors/403.php';
            return;
        }

        View::render('reports/show', compact('report'), 'Tiket ' . $report['ticket_code']);
    }

    // ── Form Buat Laporan (Login) ────────────────────────────────────────

    public function create(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'pelapor']);

        $assets      = $this->assets->findAll(['status' => 'aktif']);
        $preselected = (int)($_GET['asset_id'] ?? 0);

        View::render('reports/form', [
            'assets' => $assets,
            'old'    => ['asset_id' => $preselected ?: '', 'priority' => 'sedang'],
            'errors' => [],
        ], 'Buat Laporan Kerusakan');
    }

    public function store(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'pelapor']);
        Csrf::requireValid();

        $v = new Validator($_POST);
        $v->required('asset_id', 'Perangkat')
          ->integer('asset_id', 'Perangkat')
          ->required('category', 'Kategori')
          ->inList('category', DamageReportModel::CATEGORIES, 'Kategori')
          ->required('priority', 'Prioritas')
          ->inList('priority', DamageReportModel::PRIORITIES, 'Prioritas')
          ->required('description', 'Deskripsi Kerusakan')
          ->minLength('description', 10, 'Deskripsi Kerusakan');

        $asset = !empty($_POST['asset_id']) ? $this->assets->findById((int)$_POST['asset_id']) : null;
        $errors = $v->errors();
        if (!$asset || $asset['status'] === 'dihapus') {
            $errors['asset_id'][] = 'Perangkat yang dipilih tidak valid.';
        }

        $photoPath = null;
        if (empty($errors) && isset($_FILES['photo'])) {
            $upload = Uploader::uploadImage($_FILES['photo'], 'reports');
            if (!$upload['ok']) {
                $errors['photo'][] = $upload['error'];
            } else {
                $photoPath = $upload['path'];
            }
        }

        if (!empty($errors)) {
            View::render('reports/form', [
                'assets' => $this->assets->findAll(['status' => 'aktif']),
                'old'    => $_POST,
                'errors' => $errors,
            ], 'Buat Laporan Kerusakan');
            return;
        }

        $ticketCode = $this->model->generateTicketCode();
        $id = $this->model->create([
            'ticket_code'    => $ticketCode,
            'asset_id'       => (int)$_POST['asset_id'],
            'reporter_id'    => Auth::id(),
            'reporter_name'  => Auth::user()['name'] ?? null,
            'reporter_email' => Auth::user()['email'] ?? null,
            'category'       => $_POST['category'],
            'description'    => trim($_POST['description']),
            'photo_path'     => $photoPath,
            'priority'       => $_POST['priority'],
            'source'         => 'manual',
        ]);

        $this->log->log(Auth::id(), 'create_damage_report', "Laporan {$ticketCode} untuk {$asset['code']}", RateLimit::clientIp());

        View::redirect('/laporan-kerusakan/detail?id=' . $id, [
            'success' => "Laporan berhasil dikirim dengan kode tiket {$ticketCode}.",
        ]);
    }

    // ── Tindak Lanjut Teknisi (admin & laboran) ──────────────────────────

    public function handle(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $id     = (int)($_POST['id'] ?? 0);
        $report = $this->model->findById($id);
        if (!$report) {
            View::redirect('/laporan-kerusakan', ['error' => 'Laporan tidak ditemukan.']);
            return;
        }

        $v = new Validator($_POST);
        $v->required('status', 'Status')
          ->inList('status', DamageReportModel::STATUSES, 'Status');

        if ($v->fails()) {
            View::redirect('/laporan-kerusakan/detail?id=' . $id, ['error' => 'Status laporan tidak valid.']);
            return;
        }

        $this->model->updateStatus(
            $id,
            $_POST['status'],
            trim($_POST['handler_notes'] ?? ''),
            (int)Auth::id()
        );

        $this->log->log(
            Auth::id(),
            'handle_damage_report',
            "Tiket {$report['ticket_code']} diubah ke status {$_POST['status']}",
            RateLimit::clientIp()
        );

        View::redirect('/laporan-kerusakan/detail?id=' . $id, ['success' => 'Status laporan berhasil diperbarui.']);
    }

    // ── Form Publik via QR (/lapor?kode=...) ─────────────────────────────

    public function publicForm(): void
    {
        $code  = trim($_GET['kode'] ?? '');
        $asset = $code !== '' ? $this->assets->findByCode($code) : null;

        if ($asset && $asset['status'] === 'dihapus') {
            $asset = null;
        }

        $captcha = $this->generateCaptcha();

        View::render('reports/public_form', [
            'selectedAsset' => $asset,
            'assets'        => $this->assets->findAll(['status' => 'aktif']),
            'old'           => ['asset_id' => $asset['id'] ?? '', 'priority' => 'sedang'],
            'errors'        => [],
            'captchaLabel'  => $captcha,
        ], 'Laporkan Kerusakan Perangkat', 'public');
    }

    public function publicStore(): void
    {
        Csrf::requireValid();

        // 1. Honeypot check (harus kosong)
        if (!empty($_POST['website'])) {
            View::redirect('/lapor', ['error' => 'Permintaan ditolak.']);
            return;
        }

        // 2. Rate limit per IP
        $ip = RateLimit::clientIp();
        if (!RateLimit::check('public_report', $ip)) {
            $captcha = $this->generateCaptcha();
            View::render('reports/public_form', [
                'selectedAsset' => null,
                'assets'        => $this->assets->findAll(['status' => 'aktif']),
                'old'           => $_POST,
                'errors'        => ['rate' => ['Terlalu banyak laporan dari IP Anda. Silakan coba lagi beberapa menit lagi.']],
                'captchaLabel'  => $captcha,
            ], 'Laporkan Kerusakan Perangkat', 'public');
            return;
        }

        // 3. Validasi input + captcha matematika
        $v = new Validator($_POST);
        $v->required('asset_id', 'Perangkat')
          ->integer('asset_id', 'Perangkat')
          ->required('reporter_name', 'Nama Pelapor')
          ->maxLength('reporter_name', 100, 'Nama Pelapor')
          ->email('reporter_email', 'Email')
          ->required('category', 'Kategori')
          ->inList('category', DamageReportModel::CATEGORIES, 'Kategori')
          ->required('priority', 'Prioritas')
          ->inList('priority', DamageReportModel::PRIORITIES, 'Prioritas')
          ->required('description', 'Deskripsi Kerusakan')
          ->minLength('description', 10, 'Deskripsi Kerusakan')
          ->required('captcha', 'Verifikasi Hitungan');

        $errors = $v->errors();

        $expectedCaptcha = $_SESSION['captcha_public_report'] ?? null;
        unset($_SESSION['captcha_public_report']);
        if ($expectedCaptcha === null || (string)trim($_POST['captcha'] ?? '') !== (string)$expectedCaptcha) {
            $errors['captcha'][] = 'Jawaban verifikasi hitungan tidak tepat.';
        }

        $asset = !empty($_POST['asset_id']) ? $this->assets->findById((int)$_POST['asset_id']) : null;
        if (!$asset || $asset['status'] === 'dihapus') {
            $errors['asset_id'][] = 'Perangkat tidak valid.';
        }

        $photoPath = null;
        if (empty($errors) && isset($_FILES['photo'])) {
            $upload = Uploader::uploadImage($_FILES['photo'], 'reports');
            if (!$upload['ok']) {
                $errors['photo'][] = $upload['error'];
            } else {
                $photoPath = $upload['path'];
            }
        }

        if (!empty($errors)) {
            $captcha = $this->generateCaptcha();
            View::render('reports/public_form', [
                'selectedAsset' => $asset,
                'assets'        => $this->assets->findAll(['status' => 'aktif']),
                'old'           => $_POST,
                'errors'        => $errors,
                'captchaLabel'  => $captcha,
            ], 'Laporkan Kerusakan Perangkat', 'public');
            return;
        }

        $ticketCode = $this->model->generateTicketCode();
        $this->model->create([
            'ticket_code'    => $ticketCode,
            'asset_id'       => (int)$_POST['asset_id'],
            'reporter_id'    => Auth::check() ? Auth::id() : null,
            'reporter_name'  => trim($_POST['reporter_name']),
            'reporter_email' => trim($_POST['reporter_email'] ?? '') ?: null,
            'category'       => $_POST['category'],
            'description'    => trim($_POST['description']),
            'photo_path'     => $photoPath,
            'priority'       => $_POST['priority'],
            'source'         => 'qr_scan',
        ]);

        $this->log->log(Auth::id(), 'public_damage_report', "Laporan QR {$ticketCode} untuk {$asset['code']}", $ip);

        View::redirect('/lacak?kode=' . urlencode($ticketCode), [
            'success' => "Laporan berhasil dikirim! Simpan kode tiket Anda: {$ticketCode}",
        ]);
    }

    // ── Lacak Tiket Publik (/lacak?kode=...) ─────────────────────────────

    public function track(): void
    {
        $code   = trim($_GET['kode'] ?? '');
        $report = $code !== '' ? $this->model->findByTicketCode($code) : null;

        View::render('reports/track', [
            'code'   => $code,
            'report' => $report,
        ], 'Lacak Tiket Kerusakan', 'public');
    }

    private function generateCaptcha(): string
    {
        $a = random_int(2, 9);
        $b = random_int(1, 9);
        $_SESSION['captcha_public_report'] = $a + $b;
        return "{$a} + {$b} = ?";
    }
}
