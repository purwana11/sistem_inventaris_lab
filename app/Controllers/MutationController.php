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
use App\Models\MutationModel;
use App\Models\RoomModel;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * MutationController — Modul 11 Mutasi dan Penghapusan Aset + Berita Acara PDF.
 */
class MutationController
{
    private MutationModel $model;
    private AssetModel $assets;
    private RoomModel $rooms;
    private ActivityLogModel $log;

    public function __construct()
    {
        $this->model  = new MutationModel();
        $this->assets = new AssetModel();
        $this->rooms  = new RoomModel();
        $this->log    = new ActivityLogModel();
    }

    public function index(): void
    {
        Auth::require(['admin', 'laboran', 'kepala_lab']);
        $mutations = $this->model->allMutations();
        $disposals = $this->model->allDisposals();
        View::render('mutations/index', compact('mutations', 'disposals'), 'Mutasi & Penghapusan Aset');
    }

    // ── Mutasi Aset ──────────────────────────────────────────────────────

    public function createMutation(): void
    {
        Auth::require(['admin', 'laboran']);
        $assets = array_values(array_filter(
            $this->assets->findAll(),
            fn($a) => $a['status'] !== 'dihapus'
        ));
        View::render('mutations/mutation_form', [
            'assets' => $assets,
            'rooms'  => $this->rooms->findAll(true),
            'old'    => ['mutation_date' => date('Y-m-d')],
            'errors' => [],
        ], 'Ajukan Mutasi Aset');
    }

    public function storeMutation(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $v = new Validator($_POST);
        $v->required('asset_id', 'Perangkat')
          ->integer('asset_id', 'Perangkat')
          ->required('to_room_id', 'Ruangan Tujuan')
          ->integer('to_room_id', 'Ruangan Tujuan')
          ->required('mutation_date', 'Tanggal Mutasi')
          ->date('mutation_date', 'Tanggal Mutasi')
          ->required('reason', 'Alasan Perpindahan')
          ->minLength('reason', 5, 'Alasan Perpindahan');

        $asset = !empty($_POST['asset_id']) ? $this->assets->findById((int)$_POST['asset_id']) : null;
        $errors = $v->errors();
        if (!$asset || $asset['status'] === 'dihapus') {
            $errors['asset_id'][] = 'Perangkat tidak valid atau sudah dihapus.';
        }

        if (!empty($errors)) {
            $assets = array_values(array_filter($this->assets->findAll(), fn($a) => $a['status'] !== 'dihapus'));
            View::render('mutations/mutation_form', [
                'assets' => $assets,
                'rooms'  => $this->rooms->findAll(true),
                'old'    => $_POST,
                'errors' => $errors,
            ], 'Ajukan Mutasi Aset');
            return;
        }

        $id = $this->model->createMutation([
            'asset_id'      => $asset['id'],
            'from_room_id'  => $asset['room_id'],
            'from_desk'     => $asset['desk_number'],
            'to_room_id'    => $_POST['to_room_id'],
            'to_desk'       => $_POST['to_desk'] ?? '',
            'reason'        => $_POST['reason'],
            'mutation_date' => $_POST['mutation_date'],
            'requested_by'  => Auth::id(),
        ]);

        $this->log->log(Auth::id(), 'request_mutation', "Ajukan mutasi aset {$asset['code']} (ID={$id})", RateLimit::clientIp());
        View::redirect('/mutasi', ['success' => 'Pengajuan mutasi aset berhasil dibuat dan menunggu persetujuan.']);
    }

    public function approveMutation(): void
    {
        Auth::require(['admin', 'kepala_lab']);
        Csrf::requireValid();

        $id = (int)($_POST['id'] ?? 0);
        try {
            $this->model->approveMutation($id, (int)Auth::id());
            $this->log->log(Auth::id(), 'approve_mutation', "Setujui mutasi aset ID={$id}", RateLimit::clientIp());
            View::redirect('/mutasi', ['success' => 'Mutasi aset disetujui dan lokasi perangkat telah diperbarui.']);
        } catch (\RuntimeException $e) {
            View::redirect('/mutasi', ['error' => $e->getMessage()]);
        }
    }

    public function rejectMutation(): void
    {
        Auth::require(['admin', 'kepala_lab']);
        Csrf::requireValid();

        $id = (int)($_POST['id'] ?? 0);
        $this->model->rejectMutation($id, (int)Auth::id());
        $this->log->log(Auth::id(), 'reject_mutation', "Tolak mutasi aset ID={$id}", RateLimit::clientIp());
        View::redirect('/mutasi', ['success' => 'Pengajuan mutasi aset ditolak.']);
    }

    public function mutationPdf(): void
    {
        Auth::require(['admin', 'laboran', 'kepala_lab']);

        $id  = (int)($_GET['id'] ?? 0);
        $mut = $this->model->findMutation($id);
        if (!$mut) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        ob_start();
        require APP_PATH . '/Views/mutations/pdf_mutation.php';
        $html = ob_get_clean();

        $this->streamPdf($html, 'BA_Mutasi_' . $mut['asset_code'] . '_' . $mut['id'] . '.pdf');
    }

    // ── Penghapusan Aset ─────────────────────────────────────────────────

    public function createDisposal(): void
    {
        Auth::require(['admin', 'laboran']);
        $assets = array_values(array_filter(
            $this->assets->findAll(),
            fn($a) => $a['status'] !== 'dihapus'
        ));
        View::render('mutations/disposal_form', [
            'assets' => $assets,
            'old'    => [],
            'errors' => [],
        ], 'Ajukan Penghapusan Aset');
    }

    public function storeDisposal(): void
    {
        Auth::require(['admin', 'laboran']);
        Csrf::requireValid();

        $v = new Validator($_POST);
        $v->required('asset_id', 'Perangkat')
          ->integer('asset_id', 'Perangkat')
          ->required('reason', 'Alasan Penghapusan')
          ->minLength('reason', 5, 'Alasan Penghapusan');

        $asset  = !empty($_POST['asset_id']) ? $this->assets->findById((int)$_POST['asset_id']) : null;
        $errors = $v->errors();
        if (!$asset || $asset['status'] === 'dihapus') {
            $errors['asset_id'][] = 'Perangkat tidak valid atau sudah dihapus.';
        } elseif ($this->model->hasPendingDisposal((int)$asset['id'])) {
            $errors['asset_id'][] = 'Perangkat ini sudah memiliki pengajuan penghapusan yang sedang menunggu persetujuan.';
        }

        if (!empty($errors)) {
            $assets = array_values(array_filter($this->assets->findAll(), fn($a) => $a['status'] !== 'dihapus'));
            View::render('mutations/disposal_form', [
                'assets' => $assets,
                'old'    => $_POST,
                'errors' => $errors,
            ], 'Ajukan Penghapusan Aset');
            return;
        }

        $id = $this->model->createDisposal([
            'asset_id'       => $asset['id'],
            'reason'         => $_POST['reason'],
            'condition_desc' => $_POST['condition_desc'] ?? '',
            'requested_by'   => Auth::id(),
        ]);

        $this->log->log(Auth::id(), 'request_disposal', "Ajukan penghapusan aset {$asset['code']} (ID={$id})", RateLimit::clientIp());
        View::redirect('/mutasi', ['success' => 'Pengajuan penghapusan aset berhasil dikirim.']);
    }

    public function approveDisposal(): void
    {
        Auth::require(['admin', 'kepala_lab']);
        Csrf::requireValid();

        $id = (int)($_POST['id'] ?? 0);
        try {
            $baNumber = $this->model->approveDisposal($id, (int)Auth::id());
            $this->log->log(Auth::id(), 'approve_disposal', "Setujui penghapusan ID={$id}, BA={$baNumber}", RateLimit::clientIp());
            View::redirect('/mutasi', ['success' => "Penghapusan disetujui. Nomor Berita Acara: {$baNumber}."]);
        } catch (\RuntimeException $e) {
            View::redirect('/mutasi', ['error' => $e->getMessage()]);
        }
    }

    public function rejectDisposal(): void
    {
        Auth::require(['admin', 'kepala_lab']);
        Csrf::requireValid();

        $id     = (int)($_POST['id'] ?? 0);
        $reason = trim($_POST['rejection_reason'] ?? '');
        if ($reason === '') {
            View::redirect('/mutasi', ['error' => 'Alasan penolakan wajib diisi.']);
            return;
        }

        $this->model->rejectDisposal($id, (int)Auth::id(), $reason);
        $this->log->log(Auth::id(), 'reject_disposal', "Tolak penghapusan ID={$id}: {$reason}", RateLimit::clientIp());
        View::redirect('/mutasi', ['success' => 'Pengajuan penghapusan aset ditolak.']);
    }

    public function disposalPdf(): void
    {
        Auth::require(['admin', 'laboran', 'kepala_lab']);

        $id   = (int)($_GET['id'] ?? 0);
        $disp = $this->model->findDisposal($id);
        if (!$disp) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        ob_start();
        require APP_PATH . '/Views/mutations/pdf_disposal.php';
        $html = ob_get_clean();

        $this->streamPdf($html, 'BA_Penghapusan_' . $disp['asset_code'] . '_' . $disp['id'] . '.pdf');
    }

    private function streamPdf(string $html, string $filename): void
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream($filename, ['Attachment' => false]);
        exit;
    }
}
