<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * DamageReportModel — Modul 4 Pelaporan Kerusakan.
 */
class DamageReportModel
{
    private PDO $db;

    public const CATEGORIES = ['hardware', 'software', 'jaringan', 'kelistrikan', 'lainnya'];
    public const PRIORITIES = ['rendah', 'sedang', 'tinggi', 'kritis'];
    public const STATUSES   = ['menunggu', 'diproses', 'selesai', 'ditolak'];
    public const SOURCES    = ['manual', 'qr_scan'];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function count(array $filters = []): int
    {
        [$where, $params] = $this->buildWhere($filters);
        $sql = "SELECT COUNT(*)
                FROM damage_reports dr
                JOIN assets a ON a.id = dr.asset_id
                {$where}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function paginate(int $limit, int $offset, array $filters = []): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $sql = "SELECT dr.*, a.code AS asset_code, a.name AS asset_name,
                       r.code AS room_code, r.name AS room_name,
                       u.name AS reporter_user_name, h.name AS handler_name
                FROM damage_reports dr
                JOIN assets a ON a.id = dr.asset_id
                LEFT JOIN rooms r ON r.id = a.room_id
                LEFT JOIN users u ON u.id = dr.reporter_id
                LEFT JOIN users h ON h.id = dr.handler_id
                {$where}
                ORDER BY FIELD(dr.status, 'menunggu','diproses','selesai','ditolak'),
                         FIELD(dr.priority, 'kritis','tinggi','sedang','rendah'),
                         dr.created_at DESC
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Daftar tiket terbuka (menunggu / diproses) untuk dropdown pemeliharaan */
    public function findOpen(): array
    {
        $stmt = $this->db->query(
            "SELECT dr.id, dr.ticket_code, dr.asset_id, dr.priority, dr.status,
                    a.code AS asset_code, a.name AS asset_name
             FROM damage_reports dr
             JOIN assets a ON a.id = dr.asset_id
             WHERE dr.status IN ('menunggu', 'diproses')
             ORDER BY dr.created_at DESC"
        );
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT dr.*, a.code AS asset_code, a.name AS asset_name,
                    r.code AS room_code, r.name AS room_name,
                    u.name AS reporter_user_name, h.name AS handler_name
             FROM damage_reports dr
             JOIN assets a ON a.id = dr.asset_id
             LEFT JOIN rooms r ON r.id = a.room_id
             LEFT JOIN users u ON u.id = dr.reporter_id
             LEFT JOIN users h ON h.id = dr.handler_id
             WHERE dr.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByTicketCode(string $ticketCode): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT dr.*, a.code AS asset_code, a.name AS asset_name,
                    r.code AS room_code, r.name AS room_name
             FROM damage_reports dr
             JOIN assets a ON a.id = dr.asset_id
             LEFT JOIN rooms r ON r.id = a.room_id
             WHERE dr.ticket_code = ? LIMIT 1"
        );
        $stmt->execute([strtoupper(trim($ticketCode))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function generateTicketCode(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $code = 'TKT-' . strtoupper(bin2hex(random_bytes(4)));
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM damage_reports WHERE ticket_code = ?");
            $stmt->execute([$code]);
            if ((int)$stmt->fetchColumn() === 0) {
                return $code;
            }
        }
        return 'TKT-' . strtoupper(bin2hex(random_bytes(6)));
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO damage_reports
             (ticket_code, asset_id, reporter_id, reporter_name, reporter_email,
              category, description, photo_path, priority, source, status)
             VALUES
             (:ticket_code, :asset_id, :reporter_id, :reporter_name, :reporter_email,
              :category, :description, :photo_path, :priority, :source, 'menunggu')"
        );
        $stmt->execute([
            ':ticket_code'    => $data['ticket_code'],
            ':asset_id'       => (int)$data['asset_id'],
            ':reporter_id'    => $data['reporter_id'] ?? null,
            ':reporter_name'  => $data['reporter_name'] ?? null,
            ':reporter_email' => $data['reporter_email'] ?? null,
            ':category'       => $data['category'],
            ':description'    => $data['description'],
            ':photo_path'     => $data['photo_path'] ?? null,
            ':priority'       => $data['priority'],
            ':source'         => $data['source'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $status, ?string $handlerNotes, int $handlerId): bool
    {
        $resolvedAt = in_array($status, ['selesai', 'ditolak'], true) ? date('Y-m-d H:i:s') : null;
        $stmt = $this->db->prepare(
            "UPDATE damage_reports
             SET status = :status, handler_notes = :handler_notes,
                 handler_id = :handler_id, resolved_at = :resolved_at
             WHERE id = :id"
        );
        return $stmt->execute([
            ':status'        => $status,
            ':handler_notes' => $handlerNotes ?: null,
            ':handler_id'    => $handlerId,
            ':resolved_at'   => $resolvedAt,
            ':id'            => $id,
        ]);
    }

    private function buildWhere(array $filters): array
    {
        $where  = [];
        $params = [];

        if (!empty($filters['reporter_id'])) {
            $where[]  = "dr.reporter_id = ?";
            $params[] = (int)$filters['reporter_id'];
        }
        if (!empty($filters['q'])) {
            $like     = '%' . $filters['q'] . '%';
            $where[]  = "(dr.ticket_code LIKE ? OR a.code LIKE ? OR a.name LIKE ? OR dr.description LIKE ?)";
            $params   = array_merge($params, [$like, $like, $like, $like]);
        }
        if (!empty($filters['status'])) {
            $where[]  = "dr.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['priority'])) {
            $where[]  = "dr.priority = ?";
            $params[] = $filters['priority'];
        }
        if (!empty($filters['category'])) {
            $where[]  = "dr.category = ?";
            $params[] = $filters['category'];
        }

        $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        return [$whereStr, $params];
    }
}
