<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * ActivityLogModel — catat dan ambil log aktivitas penting.
 */
class ActivityLogModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function log(?int $userId, string $action, string $description = '', string $ip = ''): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO activity_logs (user_id, action, description, ip_address)
             VALUES (:user_id, :action, :description, :ip)"
        );
        $stmt->execute([
            ':user_id'     => $userId,
            ':action'      => $action,
            ':description' => $description,
            ':ip'          => $ip ?: ($_SERVER['REMOTE_ADDR'] ?? ''),
        ]);
    }

    public function findAll(int $limit = 50, int $offset = 0, string $search = '', string $action = ''): array
    {
        $where  = [];
        $params = [];

        if ($search !== '') {
            $where[]  = "(u.name LIKE ? OR al.description LIKE ?)";
            $like     = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($action !== '') {
            $where[]  = "al.action = ?";
            $params[] = $action;
        }

        $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT al.*, u.name AS user_name, u.username
                FROM activity_logs al
                LEFT JOIN users u ON u.id = al.user_id
                {$whereStr}
                ORDER BY al.created_at DESC
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count(string $search = '', string $action = ''): int
    {
        $where  = [];
        $params = [];

        if ($search !== '') {
            $where[]  = "(u.name LIKE ? OR al.description LIKE ?)";
            $like     = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($action !== '') {
            $where[]  = "al.action = ?";
            $params[] = $action;
        }

        $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql  = "SELECT COUNT(*) FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id {$whereStr}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function distinctActions(): array
    {
        $stmt = $this->db->query("SELECT DISTINCT action FROM activity_logs ORDER BY action ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
