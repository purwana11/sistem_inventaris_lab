<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * MaintenanceModel — Modul 5 Jadwal Pemeliharaan & Catatan Tindakan.
 * Pemotongan & pengembalian stok sparepart dilakukan dalam transaksi DB (tanpa trigger).
 */
class MaintenanceModel
{
    private PDO $db;

    public const SCHEDULE_STATUSES = ['terjadwal', 'selesai', 'terlewat', 'dibatalkan'];
    public const LOG_TYPES         = ['pemeriksaan_berkala', 'perbaikan', 'instalasi_ulang', 'penggantian_komponen'];
    public const LOG_RESULTS       = ['berhasil', 'perlu_tindak_lanjut', 'rusak_permanen'];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ══════════════════════════════════════════════════════════════════════
    // JADWAL PEMELIHARAAN BERKALA
    // ══════════════════════════════════════════════════════════════════════

    public function allSchedules(string $status = ''): array
    {
        $where  = '';
        $params = [];
        if ($status !== '') {
            $where    = 'WHERE ms.status = ?';
            $params[] = $status;
        }
        $sql = "SELECT ms.*, r.code AS room_code, r.name AS room_name, u.name AS officer_name
                FROM maintenance_schedules ms
                LEFT JOIN rooms r ON r.id = ms.room_id
                LEFT JOIN users u ON u.id = ms.officer_id
                {$where}
                ORDER BY ms.scheduled_at ASC, ms.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findSchedule(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT ms.*, r.code AS room_code, r.name AS room_name, u.name AS officer_name
             FROM maintenance_schedules ms
             LEFT JOIN rooms r ON r.id = ms.room_id
             LEFT JOIN users u ON u.id = ms.officer_id
             WHERE ms.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createSchedule(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO maintenance_schedules
             (room_id, title, scheduled_at, officer_id, status, notes, created_by)
             VALUES (:room_id, :title, :scheduled_at, :officer_id, :status, :notes, :created_by)"
        );
        $stmt->execute([
            ':room_id'      => !empty($data['room_id']) ? (int)$data['room_id'] : null,
            ':title'        => trim($data['title']),
            ':scheduled_at' => $data['scheduled_at'],
            ':officer_id'   => !empty($data['officer_id']) ? (int)$data['officer_id'] : null,
            ':status'       => $data['status'] ?? 'terjadwal',
            ':notes'        => trim($data['notes'] ?? '') ?: null,
            ':created_by'   => $data['created_by'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateSchedule(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE maintenance_schedules SET
             room_id = :room_id, title = :title, scheduled_at = :scheduled_at,
             officer_id = :officer_id, status = :status, notes = :notes
             WHERE id = :id"
        );
        return $stmt->execute([
            ':room_id'      => !empty($data['room_id']) ? (int)$data['room_id'] : null,
            ':title'        => trim($data['title']),
            ':scheduled_at' => $data['scheduled_at'],
            ':officer_id'   => !empty($data['officer_id']) ? (int)$data['officer_id'] : null,
            ':status'       => $data['status'],
            ':notes'        => trim($data['notes'] ?? '') ?: null,
            ':id'           => $id,
        ]);
    }

    public function deleteSchedule(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM maintenance_schedules WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // ══════════════════════════════════════════════════════════════════════
    // CATATAN TINDAKAN PEMELIHARAAN & PERBAIKAN
    // ══════════════════════════════════════════════════════════════════════

    public function countLogs(array $filters = []): int
    {
        [$where, $params] = $this->buildLogWhere($filters);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM maintenance_logs ml {$where}");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function paginateLogs(int $limit, int $offset, array $filters = []): array
    {
        [$where, $params] = $this->buildLogWhere($filters);
        $sql = "SELECT ml.*, a.code AS asset_code, a.name AS asset_name,
                       r.code AS room_code, u.name AS technician_name,
                       dr.ticket_code,
                       (SELECT COUNT(*) FROM maintenance_logs ml2
                        WHERE ml2.asset_id = ml.asset_id
                          AND ml2.type IN ('perbaikan','penggantian_komponen')
                          AND ml2.maintenance_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                       ) AS repairs_6m
                FROM maintenance_logs ml
                JOIN assets a ON a.id = ml.asset_id
                LEFT JOIN rooms r ON r.id = a.room_id
                LEFT JOIN users u ON u.id = ml.technician_id
                LEFT JOIN damage_reports dr ON dr.id = ml.damage_report_id
                {$where}
                ORDER BY ml.maintenance_date DESC, ml.id DESC
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findLog(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT ml.*, a.code AS asset_code, a.name AS asset_name,
                    r.code AS room_code, r.name AS room_name,
                    u.name AS technician_name,
                    dr.ticket_code, ms.title AS schedule_title
             FROM maintenance_logs ml
             JOIN assets a ON a.id = ml.asset_id
             LEFT JOIN rooms r ON r.id = a.room_id
             LEFT JOIN users u ON u.id = ml.technician_id
             LEFT JOIN damage_reports dr ON dr.id = ml.damage_report_id
             LEFT JOIN maintenance_schedules ms ON ms.id = ml.schedule_id
             WHERE ml.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function logSpareparts(int $logId): array
    {
        $stmt = $this->db->prepare(
            "SELECT msp.*, sp.code AS sparepart_code, sp.name AS sparepart_name, sp.unit
             FROM maintenance_spareparts msp
             JOIN spareparts sp ON sp.id = msp.sparepart_id
             WHERE msp.maintenance_log_id = ?"
        );
        $stmt->execute([$logId]);
        return $stmt->fetchAll();
    }

    /** Riwayat pemeliharaan per aset + jumlah perbaikan dalam 6 bulan terakhir */
    public function historyByAsset(int $assetId): array
    {
        $stmt = $this->db->prepare(
            "SELECT ml.*, u.name AS technician_name, dr.ticket_code
             FROM maintenance_logs ml
             LEFT JOIN users u ON u.id = ml.technician_id
             LEFT JOIN damage_reports dr ON dr.id = ml.damage_report_id
             WHERE ml.asset_id = ?
             ORDER BY ml.maintenance_date DESC, ml.id DESC"
        );
        $stmt->execute([$assetId]);
        return $stmt->fetchAll();
    }

    public function countRecentRepairs(int $assetId, int $months = 6): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM maintenance_logs
             WHERE asset_id = ?
               AND type IN ('perbaikan', 'penggantian_komponen')
               AND maintenance_date >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)"
        );
        $stmt->execute([$assetId, $months]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Buat catatan pemeliharaan + potong stok sparepart dalam satu transaksi DB.
     *
     * @param array<int, array{sparepart_id:int, quantity:int}> $parts
     */
    public function createLog(array $data, array $parts, ?int $actorId, bool $resolveTicket = false): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO maintenance_logs
                 (asset_id, schedule_id, damage_report_id, type, description,
                  technician_id, maintenance_date, cost, result, notes)
                 VALUES
                 (:asset_id, :schedule_id, :damage_report_id, :type, :description,
                  :technician_id, :maintenance_date, :cost, :result, :notes)"
            );
            $stmt->execute([
                ':asset_id'         => (int)$data['asset_id'],
                ':schedule_id'      => !empty($data['schedule_id']) ? (int)$data['schedule_id'] : null,
                ':damage_report_id' => !empty($data['damage_report_id']) ? (int)$data['damage_report_id'] : null,
                ':type'             => $data['type'],
                ':description'      => trim($data['description']),
                ':technician_id'    => !empty($data['technician_id']) ? (int)$data['technician_id'] : $actorId,
                ':maintenance_date' => $data['maintenance_date'],
                ':cost'             => (float)($data['cost'] ?? 0),
                ':result'           => $data['result'],
                ':notes'            => trim($data['notes'] ?? '') ?: null,
            ]);
            $logId = (int)$this->db->lastInsertId();

            $this->consumeSpareparts($logId, $parts, $actorId);

            // Jika dikaitkan ke tiket kerusakan & diminta ditandai selesai
            if ($resolveTicket && !empty($data['damage_report_id'])) {
                $this->db->prepare(
                    "UPDATE damage_reports
                     SET status = 'selesai', handler_id = COALESCE(handler_id, ?), resolved_at = NOW()
                     WHERE id = ?"
                )->execute([$actorId, (int)$data['damage_report_id']]);
            }

            // Sinkronisasi kondisi aset jika rusak permanen
            if ($data['result'] === 'rusak_permanen') {
                $this->db->prepare("UPDATE assets SET `condition` = 'rusak' WHERE id = ?")
                         ->execute([(int)$data['asset_id']]);
            } elseif ($data['result'] === 'berhasil' && !empty($data['set_asset_good'])) {
                $this->db->prepare("UPDATE assets SET `condition` = 'baik' WHERE id = ? AND status = 'aktif'")
                         ->execute([(int)$data['asset_id']]);
            }

            $this->db->commit();
            return $logId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Perbarui catatan pemeliharaan:
     * Kembalikan stok sparepart lama dalam transaksi, lalu potong stok sparepart baru.
     */
    public function updateLog(int $logId, array $data, array $parts, ?int $actorId, bool $resolveTicket = false): void
    {
        $this->db->beginTransaction();
        try {
            $this->restoreSpareparts($logId, $actorId, 'MT-' . $logId . '-EDIT');

            $stmt = $this->db->prepare(
                "UPDATE maintenance_logs SET
                 asset_id = :asset_id, schedule_id = :schedule_id, damage_report_id = :damage_report_id,
                 type = :type, description = :description, technician_id = :technician_id,
                 maintenance_date = :maintenance_date, cost = :cost, result = :result, notes = :notes
                 WHERE id = :id"
            );
            $stmt->execute([
                ':asset_id'         => (int)$data['asset_id'],
                ':schedule_id'      => !empty($data['schedule_id']) ? (int)$data['schedule_id'] : null,
                ':damage_report_id' => !empty($data['damage_report_id']) ? (int)$data['damage_report_id'] : null,
                ':type'             => $data['type'],
                ':description'      => trim($data['description']),
                ':technician_id'    => !empty($data['technician_id']) ? (int)$data['technician_id'] : $actorId,
                ':maintenance_date' => $data['maintenance_date'],
                ':cost'             => (float)($data['cost'] ?? 0),
                ':result'           => $data['result'],
                ':notes'            => trim($data['notes'] ?? '') ?: null,
                ':id'               => $logId,
            ]);

            $this->consumeSpareparts($logId, $parts, $actorId);

            if ($resolveTicket && !empty($data['damage_report_id'])) {
                $this->db->prepare(
                    "UPDATE damage_reports
                     SET status = 'selesai', handler_id = COALESCE(handler_id, ?), resolved_at = NOW()
                     WHERE id = ?"
                )->execute([$actorId, (int)$data['damage_report_id']]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Hapus catatan pemeliharaan sambil mengembalikan stok sparepart yang pernah dipakai */
    public function deleteLog(int $logId, ?int $actorId): void
    {
        $this->db->beginTransaction();
        try {
            $this->restoreSpareparts($logId, $actorId, 'MT-' . $logId . '-HAPUS');
            $this->db->prepare("DELETE FROM maintenance_logs WHERE id = ?")->execute([$logId]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Kunci baris sparepart dengan SELECT ... FOR UPDATE, validasi stok >= qty,
     * kurangi stok, lalu catat ke maintenance_spareparts & sparepart_transactions.
     */
    private function consumeSpareparts(int $logId, array $parts, ?int $actorId): void
    {
        // Gabungkan jumlah jika sparepart yang sama dipilih lebih dari sekali
        $aggregated = [];
        foreach ($parts as $p) {
            $spId = (int)($p['sparepart_id'] ?? 0);
            $qty  = (int)($p['quantity'] ?? 0);
            if ($spId > 0 && $qty > 0) {
                $aggregated[$spId] = ($aggregated[$spId] ?? 0) + $qty;
            }
        }

        foreach ($aggregated as $spId => $qty) {
            $stmt = $this->db->prepare("SELECT id, name, stock, unit_price FROM spareparts WHERE id = ? FOR UPDATE");
            $stmt->execute([$spId]);
            $sp = $stmt->fetch();

            if (!$sp) {
                throw new \RuntimeException("Sparepart ID {$spId} tidak ditemukan.");
            }

            $before = (int)$sp['stock'];
            if ($before < $qty) {
                throw new \RuntimeException(
                    "Stok sparepart \"{$sp['name']}\" tidak mencukupi (tersedia: {$before}, dibutuhkan: {$qty})."
                );
            }

            $after = $before - $qty;
            $this->db->prepare("UPDATE spareparts SET stock = ? WHERE id = ?")->execute([$after, $spId]);

            $this->db->prepare(
                "INSERT INTO maintenance_spareparts (maintenance_log_id, sparepart_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?)"
            )->execute([$logId, $spId, $qty, $sp['unit_price']]);

            $this->db->prepare(
                "INSERT INTO sparepart_transactions
                 (sparepart_id, type, quantity, stock_before, stock_after, reference, notes, user_id)
                 VALUES (?, 'keluar', ?, ?, ?, ?, 'Pemakaian pemeliharaan/perbaikan', ?)"
            )->execute([$spId, $qty, $before, $after, 'MT-' . $logId, $actorId]);
        }
    }

    /** Kembalikan stok dari maintenance_spareparts lama sebelum edit/hapus */
    private function restoreSpareparts(int $logId, ?int $actorId, string $reference): void
    {
        $stmt = $this->db->prepare("SELECT sparepart_id, quantity FROM maintenance_spareparts WHERE maintenance_log_id = ?");
        $stmt->execute([$logId]);
        $used = $stmt->fetchAll();

        foreach ($used as $row) {
            $spId = (int)$row['sparepart_id'];
            $qty  = (int)$row['quantity'];

            $spStmt = $this->db->prepare("SELECT stock FROM spareparts WHERE id = ? FOR UPDATE");
            $spStmt->execute([$spId]);
            $sp = $spStmt->fetch();
            if ($sp) {
                $before = (int)$sp['stock'];
                $after  = $before + $qty;
                $this->db->prepare("UPDATE spareparts SET stock = ? WHERE id = ?")->execute([$after, $spId]);

                $this->db->prepare(
                    "INSERT INTO sparepart_transactions
                     (sparepart_id, type, quantity, stock_before, stock_after, reference, notes, user_id)
                     VALUES (?, 'masuk', ?, ?, ?, ?, 'Pengembalian stok dari edit/hapus pemeliharaan', ?)"
                )->execute([$spId, $qty, $before, $after, $reference, $actorId]);
            }
        }

        $this->db->prepare("DELETE FROM maintenance_spareparts WHERE maintenance_log_id = ?")->execute([$logId]);
    }

    private function buildLogWhere(array $filters): array
    {
        $where  = [];
        $params = [];

        if (!empty($filters['asset_id'])) {
            $where[]  = "ml.asset_id = ?";
            $params[] = (int)$filters['asset_id'];
        }
        if (!empty($filters['type'])) {
            $where[]  = "ml.type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['result'])) {
            $where[]  = "ml.result = ?";
            $params[] = $filters['result'];
        }

        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }
}
