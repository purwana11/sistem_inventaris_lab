<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Models\AssetModel;
use App\Models\RoomModel;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

/**
 * QrController — Modul 3 QR Code Perangkat.
 * QR hanya berisi URL halaman detail publik (/aset/detail?kode=...).
 */
class QrController
{
    private AssetModel $assets;
    private RoomModel $rooms;

    public function __construct()
    {
        $this->assets = new AssetModel();
        $this->rooms  = new RoomModel();
    }

    /** Daftar aset untuk cetak QR satuan / massal per ruangan */
    public function index(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab']);

        $roomId  = (int)($_GET['room_id'] ?? 0) ?: null;
        $search  = trim($_GET['q'] ?? '');
        $filters = [
            'q'       => $search,
            'room_id' => $roomId,
            'status'  => 'aktif',
        ];

        $page    = max(1, (int)($_GET['hal'] ?? 1));
        $perPage = 24;
        $offset  = ($page - 1) * $perPage;

        $assets = $this->assets->paginate($perPage, $offset, $filters);
        $total  = $this->assets->count($filters);
        $pages  = (int)ceil($total / $perPage);
        $rooms  = $this->rooms->findAll(true);

        View::render('qr/index', compact('assets', 'total', 'page', 'pages', 'roomId', 'search', 'rooms'), 'QR Code Perangkat');
    }

    /** Stream gambar SVG QR untuk satu aset */
    public function image(): void
    {
        Auth::require(['admin', 'laboran', 'dosen', 'kepala_lab']);

        $code = trim($_GET['kode'] ?? '');
        if ($code === '') {
            http_response_code(400);
            exit('Kode aset tidak valid.');
        }

        $asset = $this->assets->findByCode($code);
        if (!$asset) {
            http_response_code(404);
            exit('Aset tidak ditemukan.');
        }

        $svg = $this->generateQrSvg($this->publicUrl($asset['code']));
        header('Content-Type: image/svg+xml');
        header('Cache-Control: public, max-age=86400');
        echo $svg;
        exit;
    }

    /** Halaman cetak QR satuan */
    public function printSingle(): void
    {
        Auth::require(['admin', 'laboran']);

        $id    = (int)($_GET['id'] ?? 0);
        $asset = $this->assets->findById($id);
        if (!$asset) {
            http_response_code(404);
            require APP_PATH . '/Views/errors/404.php';
            return;
        }

        $items = [[
            'asset' => $asset,
            'url'   => $this->publicUrl($asset['code']),
            'svg'   => $this->generateQrSvg($this->publicUrl($asset['code']), 160),
        ]];

        $printTitle = 'Cetak QR — ' . $asset['code'];
        require APP_PATH . '/Views/qr/print.php';
    }

    /** Halaman cetak QR massal per ruangan */
    public function printRoom(): void
    {
        Auth::require(['admin', 'laboran']);

        $roomId = (int)($_GET['room_id'] ?? 0);
        $room   = $this->rooms->findById($roomId);
        if (!$room) {
            View::redirect('/qr', ['error' => 'Pilih ruangan yang valid untuk cetak massal.']);
            return;
        }

        $assets = $this->assets->findAll([
            'room_id' => $roomId,
            'status'  => 'aktif',
        ]);

        $items = [];
        foreach ($assets as $a) {
            $url     = $this->publicUrl($a['code']);
            $items[] = [
                'asset' => $a,
                'url'   => $url,
                'svg'   => $this->generateQrSvg($url, 140),
            ];
        }

        $printTitle = 'Cetak QR Ruangan — ' . $room['code'];
        require APP_PATH . '/Views/qr/print.php';
    }

    /** Halaman scanner kamera (untuk pengguna yang login) */
    public function scanner(): void
    {
        Auth::require();
        View::render('qr/scanner', [], 'Scan QR Perangkat');
    }

    /**
     * Halaman detail publik (/aset/detail?kode=INV-001).
     * Tidak memerlukan login; TIDAK menampilkan data sensitif.
     */
    public function publicDetail(): void
    {
        $code  = trim($_GET['kode'] ?? '');
        $asset = $code !== '' ? $this->assets->findByCode($code) : null;

        if (!$asset || $asset['status'] === 'dihapus') {
            http_response_code(404);
            View::render('qr/public_not_found', ['code' => $code], 'Perangkat Tidak Ditemukan', 'public');
            return;
        }

        // Ambil riwayat pemeliharaan publik (tanpa biaya, nama teknisi, atau catatan sensitif)
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT maintenance_date, type, result
             FROM maintenance_logs
             WHERE asset_id = ?
             ORDER BY maintenance_date DESC, id DESC
             LIMIT 10"
        );
        $stmt->execute([(int)$asset['id']]);
        $history = $stmt->fetchAll();

        View::render('qr/public_detail', [
            'asset'   => $asset,
            'history' => $history,
        ], 'Detail Perangkat — ' . $asset['code'], 'public');
    }

    private function publicUrl(string $code): string
    {
        return APP_URL . '/aset/detail?kode=' . urlencode($code);
    }

    private function generateQrSvg(string $content, int $size = 180): string
    {
        $qrCode = new QrCode(
            data: $content,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $size,
            margin: 6
        );
        $writer = new SvgWriter();
        return $writer->write($qrCode)->getString();
    }
}
