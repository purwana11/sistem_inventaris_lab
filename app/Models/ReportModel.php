<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * ReportModel — Modul 8 Penyedia Data Laporan.
 */
class ReportModel
{
    private PDO $db;

    public const REPORT_TYPES = [
        'inventaris'      => 'Inventaris Seluruh Perangkat',
        'kerusakan'       => 'Laporan Kerusakan per Periode',
        'pemeliharaan'    => 'Pemeliharaan dan Perbaikan',
        'kondisi_ruangan' => 'Kondisi Perangkat per Ruangan',
        'software_wajib'  => 'Rekap Software Wajib Mata Kuliah',
        'sparepart'       => 'Pemakaian Sparepart',
        'kedaluwarsa'     => 'Garansi & Lisensi Akan Habis',
    ];

    public const DOSEN_ALLOWED = ['kondisi_ruangan', 'software_wajib'];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Ambil judul, header kolom, dan baris data untuk satu jenis laporan.
     *
     * @return array{title: string, columns: string[], rows: array<int, array<int, string>>}
     */
    public function generate(string $type, array $filters): array
    {
        $roomId = !empty($filters['room_id']) ? (int)$filters['room_id'] : null;
        $start  = $filters['start_date'] ?: date('Y-m-01');
        $end    = $filters['end_date'] ?: date('Y-m-d');

        return match ($type) {
            'inventaris'      => $this->inventaris($roomId),
            'kerusakan'       => $this->kerusakan($roomId, $start, $end),
            'pemeliharaan'    => $this->pemeliharaan($roomId, $start, $end),
            'kondisi_ruangan' => $this->kondisiRuangan($roomId),
            'software_wajib'  => $this->softwareWajib(),
            'sparepart'       => $this->sparepartUsage($start, $end),
            'kedaluwarsa'     => $this->expiring($roomId),
            default           => $this->inventaris($roomId),
        };
    }

    private function inventaris(?int $roomId): array
    {
        $where  = ["a.status != 'dihapus'"];
        $params = [];
        if ($roomId) {
            $where[]  = "a.room_id = ?";
            $params[] = $roomId;
        }
        $sql = "SELECT a.code, a.name, a.category, a.brand, a.model, r.code AS room_code,
                       a.desk_number, a.condition, a.warranty_end
                FROM assets a
                LEFT JOIN rooms r ON r.id = a.room_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY a.code ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [
                $r['code'],
                $r['name'],
                $r['category'],
                trim(($r['brand'] ?? '') . ' ' . ($r['model'] ?? '')) ?: '-',
                ($r['room_code'] ?? '-') . ($r['desk_number'] ? ' / ' . $r['desk_number'] : ''),
                ucfirst($r['condition']),
                $r['warranty_end'] ? date('d/m/Y', strtotime($r['warranty_end'])) : '-',
            ];
        }
        return [
            'title'   => self::REPORT_TYPES['inventaris'],
            'columns' => ['Kode', 'Nama Perangkat', 'Kategori', 'Merek / Model', 'Ruangan / Meja', 'Kondisi', 'Akhir Garansi'],
            'rows'    => $rows,
        ];
    }

    private function kerusakan(?int $roomId, string $start, string $end): array
    {
        $where  = ["DATE(dr.created_at) BETWEEN ? AND ?"];
        $params = [$start, $end];
        if ($roomId) {
            $where[]  = "a.room_id = ?";
            $params[] = $roomId;
        }
        $sql = "SELECT dr.ticket_code, dr.created_at, a.code AS asset_code, a.name AS asset_name,
                       r.code AS room_code, dr.category, dr.priority, dr.status
                FROM damage_reports dr
                JOIN assets a ON a.id = dr.asset_id
                LEFT JOIN rooms r ON r.id = a.room_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY dr.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [
                $r['ticket_code'],
                date('d/m/Y', strtotime($r['created_at'])),
                $r['asset_code'] . ' — ' . $r['asset_name'],
                $r['room_code'] ?? '-',
                ucfirst($r['category']),
                ucfirst($r['priority']),
                ucfirst($r['status']),
            ];
        }
        return [
            'title'   => self::REPORT_TYPES['kerusakan'] . " ({$start} s.d. {$end})",
            'columns' => ['Kode Tiket', 'Tanggal', 'Perangkat', 'Ruangan', 'Kategori', 'Prioritas', 'Status'],
            'rows'    => $rows,
        ];
    }

    private function pemeliharaan(?int $roomId, string $start, string $end): array
    {
        $where  = ["ml.maintenance_date BETWEEN ? AND ?"];
        $params = [$start, $end];
        if ($roomId) {
            $where[]  = "a.room_id = ?";
            $params[] = $roomId;
        }
        $sql = "SELECT ml.maintenance_date, a.code AS asset_code, a.name AS asset_name,
                       ml.type, ml.description, u.name AS tech_name, ml.cost, ml.result
                FROM maintenance_logs ml
                JOIN assets a ON a.id = ml.asset_id
                LEFT JOIN users u ON u.id = ml.technician_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY ml.maintenance_date DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [
                date('d/m/Y', strtotime($r['maintenance_date'])),
                $r['asset_code'] . ' — ' . $r['asset_name'],
                str_replace('_', ' ', ucfirst($r['type'])),
                mb_strimwidth($r['description'], 0, 60, '…'),
                $r['tech_name'] ?? '-',
                'Rp ' . number_format((float)$r['cost'], 0, ',', '.'),
                str_replace('_', ' ', ucfirst($r['result'])),
            ];
        }
        return [
            'title'   => self::REPORT_TYPES['pemeliharaan'] . " ({$start} s.d. {$end})",
            'columns' => ['Tanggal', 'Perangkat', 'Tipe', 'Tindakan', 'Teknisi', 'Biaya', 'Hasil'],
            'rows'    => $rows,
        ];
    }

    private function kondisiRuangan(?int $roomId): array
    {
        $where  = ["r.is_active = 1"];
        $params = [];
        if ($roomId) {
            $where[]  = "r.id = ?";
            $params[] = $roomId;
        }
        $sql = "SELECT r.code, r.name,
                       SUM(CASE WHEN a.condition = 'baik' AND a.status != 'dihapus' THEN 1 ELSE 0 END) AS baik,
                       SUM(CASE WHEN a.condition = 'diperbaiki' AND a.status != 'dihapus' THEN 1 ELSE 0 END) AS diperbaiki,
                       SUM(CASE WHEN a.condition = 'rusak' AND a.status != 'dihapus' THEN 1 ELSE 0 END) AS rusak,
                       SUM(CASE WHEN a.status != 'dihapus' THEN 1 ELSE 0 END) AS total
                FROM rooms r
                LEFT JOIN assets a ON a.room_id = r.id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY r.id, r.code, r.name
                ORDER BY r.code ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [
                $r['code'],
                $r['name'],
                (string)(int)$r['baik'],
                (string)(int)$r['diperbaiki'],
                (string)(int)$r['rusak'],
                (string)(int)$r['total'],
            ];
        }
        return [
            'title'   => self::REPORT_TYPES['kondisi_ruangan'],
            'columns' => ['Kode Ruang', 'Nama Ruangan', 'Baik', 'Diperbaiki', 'Rusak', 'Total Aktif'],
            'rows'    => $rows,
        ];
    }

    private function softwareWajib(): array
    {
        $totalPc = (int)$this->db->query(
            "SELECT COUNT(*) FROM assets WHERE status = 'aktif' AND category IN ('pc', 'laptop')"
        )->fetchColumn();

        $sql = "SELECT c.code AS course_code, c.name AS course_name,
                       s.name AS software_name, s.version,
                       (SELECT COUNT(*) FROM asset_software asw
                        JOIN assets a ON a.id = asw.asset_id
                        WHERE asw.software_id = s.id
                          AND asw.install_status = 'terpasang'
                          AND a.status = 'aktif'
                          AND a.category IN ('pc', 'laptop')
                       ) AS installed_count
                FROM course_software_requirements csr
                JOIN courses c ON c.id = csr.course_id
                JOIN softwares s ON s.id = csr.software_id
                ORDER BY c.code ASC, s.name ASC";

        $rows = [];
        foreach ($this->db->query($sql)->fetchAll() as $r) {
            $installed = (int)$r['installed_count'];
            $missing   = max(0, $totalPc - $installed);
            $rows[] = [
                $r['course_code'] . ' — ' . $r['course_name'],
                $r['software_name'] . ($r['version'] ? ' v' . $r['version'] : ''),
                (string)$installed,
                (string)$missing,
                (string)$totalPc,
            ];
        }
        return [
            'title'   => self::REPORT_TYPES['software_wajib'],
            'columns' => ['Mata Kuliah', 'Software Wajib', 'PC Terpasang', 'PC Belum Terpasang', 'Total PC/Laptop'],
            'rows'    => $rows,
        ];
    }

    private function sparepartUsage(string $start, string $end): array
    {
        $stmt = $this->db->prepare(
            "SELECT st.created_at, sp.code, sp.name, sp.unit, st.type, st.quantity,
                    st.stock_before, st.stock_after, st.reference, u.name AS user_name
             FROM sparepart_transactions st
             JOIN spareparts sp ON sp.id = st.sparepart_id
             LEFT JOIN users u ON u.id = st.user_id
             WHERE DATE(st.created_at) BETWEEN ? AND ?
             ORDER BY st.created_at DESC"
        );
        $stmt->execute([$start, $end]);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [
                date('d/m/Y H:i', strtotime($r['created_at'])),
                $r['code'] . ' — ' . $r['name'],
                ucfirst($r['type']),
                $r['quantity'] . ' ' . $r['unit'],
                $r['stock_before'] . ' → ' . $r['stock_after'],
                $r['reference'] ?? '-',
                $r['user_name'] ?? '-',
            ];
        }
        return [
            'title'   => self::REPORT_TYPES['sparepart'] . " ({$start} s.d. {$end})",
            'columns' => ['Waktu', 'Sparepart', 'Jenis', 'Jumlah', 'Stok', 'Referensi', 'Petugas'],
            'rows'    => $rows,
        ];
    }

    private function expiring(?int $roomId): array
    {
        $rows = [];

        // Garansi perangkat habis <= 60 hari atau sudah habis
        $where  = ["a.status = 'aktif'", "a.warranty_end IS NOT NULL", "a.warranty_end <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)"];
        $params = [];
        if ($roomId) {
            $where[]  = "a.room_id = ?";
            $params[] = $roomId;
        }
        $stmt = $this->db->prepare(
            "SELECT a.code, a.name, r.code AS room_code, a.warranty_end
             FROM assets a
             LEFT JOIN rooms r ON r.id = a.room_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY a.warranty_end ASC"
        );
        $stmt->execute($params);
        foreach ($stmt->fetchAll() as $r) {
            $status = $r['warranty_end'] < date('Y-m-d') ? 'Sudah Habis' : 'Akan Habis';
            $rows[] = [
                'Garansi Perangkat',
                $r['code'] . ' — ' . $r['name'],
                $r['room_code'] ?? '-',
                date('d/m/Y', strtotime($r['warranty_end'])),
                $status,
            ];
        }

        // Lisensi software habis <= 60 hari atau sudah habis
        $swStmt = $this->db->query(
            "SELECT name, version, license_type, license_expiry
             FROM softwares
             WHERE license_expiry IS NOT NULL
               AND license_expiry <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)
             ORDER BY license_expiry ASC"
        );
        foreach ($swStmt->fetchAll() as $sw) {
            $status = $sw['license_expiry'] < date('Y-m-d') ? 'Sudah Habis' : 'Akan Habis';
            $rows[] = [
                'Lisensi Software',
                $sw['name'] . ($sw['version'] ? ' v' . $sw['version'] : ''),
                ucfirst(str_replace('_', ' ', $sw['license_type'])),
                date('d/m/Y', strtotime($sw['license_expiry'])),
                $status,
            ];
        }

        return [
            'title'   => self::REPORT_TYPES['kedaluwarsa'],
            'columns' => ['Jenis', 'Item', 'Lokasi / Lisensi', 'Tanggal Berakhir', 'Keterangan'],
            'rows'    => $rows,
        ];
    }
}
