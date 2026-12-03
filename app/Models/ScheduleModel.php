<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * ScheduleModel — Modul 10 Booking Lab dan Jadwal Praktikum.
 */
class ScheduleModel
{
    private PDO $db;

    public const TYPES    = ['praktikum', 'booking'];
    public const STATUSES = ['menunggu', 'disetujui', 'ditolak', 'selesai'];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Deteksi bentrok jadwal pada ruangan & tanggal yang sama.
     * Kondisi overlap: :start < end_time AND :end > start_time
     */
    public function findConflict(int $roomId, string $date, string $startTime, string $endTime, ?int $excludeId = null): ?array
    {
        $sql = "SELECT id, title, schedule_date, start_time, end_time, status
                FROM lab_schedules
                WHERE room_id = :room_id
                  AND schedule_date = :schedule_date
                  AND status IN ('menunggu', 'disetujui')
                  AND :start_time < end_time
                  AND :end_time > start_time";

        $params = [
            ':room_id'       => $roomId,
            ':schedule_date' => $date,
            ':start_time'    => $startTime,
            ':end_time'      => $endTime,
        ];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }

        $sql .= " LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Simpan satu jadwal atau jadwal mingguan berulang sampai $untilDate dalam satu transaksi */
    public function createSchedules(array $data, bool $repeatWeekly = false, ?string $untilDate = null): int
    {
        $dates = [$data['schedule_date']];

        if ($repeatWeekly && $untilDate) {
            $cur = new \DateTimeImmutable($data['schedule_date']);
            $end = new \DateTimeImmutable($untilDate);
            $cur = $cur->modify('+7 days');
            $safety = 0;
            while ($cur <= $end && $safety < 30) {
                $dates[] = $cur->format('Y-m-d');
                $cur = $cur->modify('+7 days');
                $safety++;
            }
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO lab_schedules
                 (room_id, course_id, title, lecturer, schedule_date, start_time, end_time,
                  type, status, requested_by, approved_by, notes)
                 VALUES
                 (:room_id, :course_id, :title, :lecturer, :schedule_date, :start_time, :end_time,
                  :type, :status, :requested_by, :approved_by, :notes)"
            );

            foreach ($dates as $dt) {
                $conflict = $this->findConflict((int)$data['room_id'], $dt, $data['start_time'], $data['end_time']);
                if ($conflict) {
                    $tgl = date('d/m/Y', strtotime($dt));
                    throw new \RuntimeException(
                        "Jadwal bentrok pada {$tgl} dengan \"{$conflict['title']}\" ("
                        . substr($conflict['start_time'], 0, 5) . '–' . substr($conflict['end_time'], 0, 5) . ').'
                    );
                }

                $stmt->execute([
                    ':room_id'       => (int)$data['room_id'],
                    ':course_id'     => !empty($data['course_id']) ? (int)$data['course_id'] : null,
                    ':title'         => trim($data['title']),
                    ':lecturer'      => trim($data['lecturer'] ?? '') ?: null,
                    ':schedule_date' => $dt,
                    ':start_time'    => $data['start_time'],
                    ':end_time'      => $data['end_time'],
                    ':type'          => $data['type'],
                    ':status'        => $data['status'],
                    ':requested_by'  => $data['requested_by'] ?? null,
                    ':approved_by'   => $data['approved_by'] ?? null,
                    ':notes'         => trim($data['notes'] ?? '') ?: null,
                ]);
            }

            $this->db->commit();
            return count($dates);
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function findByRoomAndMonth(?int $roomId, string $yearMonth): array
    {
        $start = $yearMonth . '-01';
        $end   = date('Y-m-t', strtotime($start));

        $where  = ["ls.schedule_date BETWEEN ? AND ?"];
        $params = [$start, $end];

        if ($roomId !== null && $roomId > 0) {
            $where[]  = "ls.room_id = ?";
            $params[] = $roomId;
        }

        $sql = "SELECT ls.*, r.code AS room_code, r.name AS room_name,
                       c.code AS course_code, c.name AS course_name,
                       u.name AS requester_name
                FROM lab_schedules ls
                JOIN rooms r ON r.id = ls.room_id
                LEFT JOIN courses c ON c.id = ls.course_id
                LEFT JOIN users u ON u.id = ls.requested_by
                WHERE " . implode(' AND ', $where) . "
                ORDER BY ls.schedule_date ASC, ls.start_time ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function pendingBookings(): array
    {
        return $this->db->query(
            "SELECT ls.*, r.code AS room_code, r.name AS room_name, u.name AS requester_name
             FROM lab_schedules ls
             JOIN rooms r ON r.id = ls.room_id
             LEFT JOIN users u ON u.id = ls.requested_by
             WHERE ls.status = 'menunggu'
             ORDER BY ls.schedule_date ASC, ls.start_time ASC"
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM lab_schedules WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function approve(int $id, int $approverId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE lab_schedules SET status = 'disetujui', approved_by = ?, rejection_reason = NULL WHERE id = ?"
        );
        return $stmt->execute([$approverId, $id]);
    }

    public function reject(int $id, int $approverId, string $reason): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE lab_schedules SET status = 'ditolak', approved_by = ?, rejection_reason = ? WHERE id = ?"
        );
        return $stmt->execute([$approverId, $reason, $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM lab_schedules WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
