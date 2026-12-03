<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * MutationModel — Modul 11 Mutasi dan Penghapusan Aset.
 */
class MutationModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ══════════════════════════════════════════════════════════════════════
    // MUTASI ASET
    // ══════════════════════════════════════════════════════════════════════

    public function allMutations(): array
    {
        return $this->db->query(
            "SELECT am.*, a.code AS asset_code, a.name AS asset_name,
                    fr.code AS from_room_code, fr.name AS from_room_name,
                    tr.code AS to_room_code, tr.name AS to_room_name,
                    req.name AS requester_name, app.name AS approver_name
             FROM asset_mutations am
             JOIN assets a ON a.id = am.asset_id
             LEFT JOIN rooms fr ON fr.id = am.from_room_id
             LEFT JOIN rooms tr ON tr.id = am.to_room_id
             LEFT JOIN users req ON req.id = am.requested_by
             LEFT JOIN users app ON app.id = am.approved_by
             ORDER BY am.created_at DESC, am.id DESC"
        )->fetchAll();
    }

    public function findMutation(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT am.*, a.code AS asset_code, a.name AS asset_name, a.brand, a.model, a.serial_number,
                    fr.code AS from_room_code, fr.name AS from_room_name,
                    tr.code AS to_room_code, tr.name AS to_room_name,
                    req.name AS requester_name, app.name AS approver_name
             FROM asset_mutations am
             JOIN assets a ON a.id = am.asset_id
             LEFT JOIN rooms fr ON fr.id = am.from_room_id
             LEFT JOIN rooms tr ON tr.id = am.to_room_id
             LEFT JOIN users req ON req.id = am.requested_by
             LEFT JOIN users app ON app.id = am.approved_by
             WHERE am.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createMutation(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO asset_mutations
             (asset_id, from_room_id, from_desk, to_room_id, to_desk, reason, mutation_date, requested_by, status)
             VALUES
             (:asset_id, :from_room_id, :from_desk, :to_room_id, :to_desk, :reason, :mutation_date, :requested_by, 'diajukan')"
        );
        $stmt->execute([
            ':asset_id'      => (int)$data['asset_id'],
            ':from_room_id'  => $data['from_room_id'] ?: null,
            ':from_desk'     => $data['from_desk'] ?: null,
            ':to_room_id'    => (int)$data['to_room_id'],
            ':to_desk'       => trim($data['to_desk'] ?? '') ?: null,
            ':reason'        => trim($data['reason']),
            ':mutation_date' => $data['mutation_date'],
            ':requested_by'  => $data['requested_by'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Setujui mutasi dalam satu transaksi:
     * catat status disetujui di asset_mutations, lalu perbarui assets.room_id, desk_number, status.
     */
    public function approveMutation(int $id, int $approverId): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT * FROM asset_mutations WHERE id = ? FOR UPDATE");
            $stmt->execute([$id]);
            $mut = $stmt->fetch();
            if (!$mut || $mut['status'] !== 'diajukan') {
                throw new \RuntimeException('Pengajuan mutasi tidak valid atau sudah diproses.');
            }

            $this->db->prepare(
                "UPDATE asset_mutations SET status = 'disetujui', approved_by = ? WHERE id = ?"
            )->execute([$approverId, $id]);

            $this->db->prepare(
                "UPDATE assets SET room_id = ?, desk_number = ?, status = 'dipindahkan' WHERE id = ?"
            )->execute([$mut['to_room_id'], $mut['to_desk'], $mut['asset_id']]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function rejectMutation(int $id, int $approverId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE asset_mutations SET status = 'ditolak', approved_by = ? WHERE id = ? AND status = 'diajukan'"
        );
        return $stmt->execute([$approverId, $id]);
    }

    // ══════════════════════════════════════════════════════════════════════
    // PENGHAPUSAN ASET
    // ══════════════════════════════════════════════════════════════════════

    public function allDisposals(): array
    {
        return $this->db->query(
            "SELECT ad.*, a.code AS asset_code, a.name AS asset_name,
                    r.code AS room_code, r.name AS room_name,
                    req.name AS requester_name, app.name AS approver_name
             FROM asset_disposals ad
             JOIN assets a ON a.id = ad.asset_id
             LEFT JOIN rooms r ON r.id = a.room_id
             LEFT JOIN users req ON req.id = ad.requested_by
             LEFT JOIN users app ON app.id = ad.approved_by
             ORDER BY ad.requested_at DESC, ad.id DESC"
        )->fetchAll();
    }

    public function findDisposal(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT ad.*, a.code AS asset_code, a.name AS asset_name, a.brand, a.model, a.serial_number,
                    a.purchase_date, r.code AS room_code, r.name AS room_name,
                    req.name AS requester_name, app.name AS approver_name
             FROM asset_disposals ad
             JOIN assets a ON a.id = ad.asset_id
             LEFT JOIN rooms r ON r.id = a.room_id
             LEFT JOIN users req ON req.id = ad.requested_by
             LEFT JOIN users app ON app.id = ad.approved_by
             WHERE ad.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function hasPendingDisposal(int $assetId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM asset_disposals WHERE asset_id = ? AND status = 'diajukan'"
        );
        $stmt->execute([$assetId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function createDisposal(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO asset_disposals (asset_id, reason, condition_desc, status, requested_by)
             VALUES (:asset_id, :reason, :condition_desc, 'diajukan', :requested_by)"
        );
        $stmt->execute([
            ':asset_id'       => (int)$data['asset_id'],
            ':reason'         => trim($data['reason']),
            ':condition_desc' => trim($data['condition_desc'] ?? '') ?: null,
            ':requested_by'   => $data['requested_by'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Setujui penghapusan dalam satu transaksi:
     * buat nomor berita acara BA/HAPUS/{tahun}/{urut}, tandai disetujui, ubah status aset ke 'dihapus'.
     */
    public function approveDisposal(int $id, int $approverId): string
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT * FROM asset_disposals WHERE id = ? FOR UPDATE");
            $stmt->execute([$id]);
            $disp = $stmt->fetch();
            if (!$disp || $disp['status'] !== 'diajukan') {
                throw new \RuntimeException('Pengajuan penghapusan tidak valid atau sudah diproses.');
            }

            $year   = date('Y');
            $prefix = "BA/HAPUS/{$year}/";
            $cntStmt = $this->db->prepare(
                "SELECT COUNT(*) FROM asset_disposals WHERE ba_number LIKE ? FOR UPDATE"
            );
            $cntStmt->execute([$prefix . '%']);
            $nextSeq  = (int)$cntStmt->fetchColumn() + 1;
            $baNumber = $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);

            $this->db->prepare(
                "UPDATE asset_disposals
                 SET status = 'disetujui', ba_number = ?, approved_by = ?, resolved_at = NOW()
                 WHERE id = ?"
            )->execute([$baNumber, $approverId, $id]);

            $this->db->prepare(
                "UPDATE assets SET status = 'dihapus', `condition` = 'dihapus' WHERE id = ?"
            )->execute([$disp['asset_id']]);

            $this->db->commit();
            return $baNumber;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function rejectDisposal(int $id, int $approverId, string $reason): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE asset_disposals
             SET status = 'ditolak', approved_by = ?, rejection_reason = ?, resolved_at = NOW()
             WHERE id = ? AND status = 'diajukan'"
        );
        return $stmt->execute([$approverId, $reason, $id]);
    }
}
