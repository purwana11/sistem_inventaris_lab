<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * RoomModel — CRUD ruangan laboratorium.
 */
class RoomModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function findAll(bool $activeOnly = false): array
    {
        $sql    = "SELECT * FROM rooms";
        $params = [];
        if ($activeOnly) {
            $sql   .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY code ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count(string $search = ''): int
    {
        $sql    = "SELECT COUNT(*) FROM rooms";
        $params = [];
        if ($search !== '') {
            $sql   .= " WHERE code LIKE ? OR name LIKE ?";
            $like   = '%' . $search . '%';
            $params = [$like, $like];
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function paginate(int $limit, int $offset, string $search = ''): array
    {
        $sql    = "SELECT * FROM rooms";
        $params = [];
        if ($search !== '') {
            $sql   .= " WHERE code LIKE ? OR name LIKE ?";
            $like   = '%' . $search . '%';
            $params = [$like, $like];
        }
        $sql .= " ORDER BY code ASC LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM rooms WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO rooms (code, name, capacity, location, description, is_active)
             VALUES (:code, :name, :capacity, :location, :description, :is_active)"
        );
        $stmt->execute([
            ':code'        => strtoupper(trim($data['code'])),
            ':name'        => $data['name'],
            ':capacity'    => (int)($data['capacity'] ?? 0),
            ':location'    => $data['location'] ?? null,
            ':description' => $data['description'] ?? null,
            ':is_active'   => !empty($data['is_active']) ? 1 : 0,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE rooms SET code = :code, name = :name, capacity = :capacity,
             location = :location, description = :description, is_active = :is_active
             WHERE id = :id"
        );
        return $stmt->execute([
            ':code'        => strtoupper(trim($data['code'])),
            ':name'        => $data['name'],
            ':capacity'    => (int)($data['capacity'] ?? 0),
            ':location'    => $data['location'] ?? null,
            ':description' => $data['description'] ?? null,
            ':is_active'   => !empty($data['is_active']) ? 1 : 0,
            ':id'          => $id,
        ]);
    }

    /**
     * Cek apakah ruangan masih digunakan aset.
     * Jika ya, tolak penghapusan (data integritas).
     */
    public function hasAssets(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM assets WHERE room_id = ?");
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM rooms WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
