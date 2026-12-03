<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * AssetModel — CRUD aset/inventaris.
 */
class AssetModel
{
    private PDO $db;

    // Kategori & kondisi aset (konstan untuk validasi & tampilan)
    public const CATEGORIES = ['pc','laptop','monitor','jaringan','proyektor','periferal','lainnya'];
    public const CONDITIONS = ['baik','rusak','diperbaiki','dihapus'];
    public const STATUSES   = ['aktif','dipindahkan','dihapus'];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ── Daftar + Paginasi ────────────────────────────────────────────────

    public function count(array $filters = []): int
    {
        [$where, $params] = $this->buildWhere($filters);
        $sql = "SELECT COUNT(*) FROM assets a LEFT JOIN rooms r ON r.id = a.room_id {$where}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function paginate(int $limit, int $offset, array $filters = []): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $sql = "SELECT a.*, r.name AS room_name, r.code AS room_code
                FROM assets a
                LEFT JOIN rooms r ON r.id = a.room_id
                {$where}
                ORDER BY a.code ASC
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Semua aset tanpa pagination (untuk ekspor Excel) */
    public function findAll(array $filters = []): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $sql = "SELECT a.*, r.name AS room_name, r.code AS room_code
                FROM assets a
                LEFT JOIN rooms r ON r.id = a.room_id
                {$where}
                ORDER BY a.code ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function buildWhere(array $filters): array
    {
        $where  = [];
        $params = [];

        if (!empty($filters['q'])) {
            $like     = '%' . $filters['q'] . '%';
            $where[]  = "(a.code LIKE ? OR a.name LIKE ? OR a.brand LIKE ? OR a.serial_number LIKE ?)";
            $params   = array_merge($params, [$like, $like, $like, $like]);
        }
        if (!empty($filters['room_id'])) {
            $where[]  = "a.room_id = ?";
            $params[] = (int)$filters['room_id'];
        }
        if (!empty($filters['category'])) {
            $where[]  = "a.category = ?";
            $params[] = $filters['category'];
        }
        if (!empty($filters['condition'])) {
            $where[]  = "a.condition = ?";
            $params[] = $filters['condition'];
        }
        if (!empty($filters['status'])) {
            $where[]  = "a.status = ?";
            $params[] = $filters['status'];
        }

        $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        return [$whereStr, $params];
    }

    // ── CRUD ─────────────────────────────────────────────────────────────

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, r.name AS room_name, r.code AS room_code
             FROM assets a
             LEFT JOIN rooms r ON r.id = a.room_id
             WHERE a.id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByCode(string $code): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, r.name AS room_name FROM assets a
             LEFT JOIN rooms r ON r.id = a.room_id
             WHERE a.code = ? LIMIT 1"
        );
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO assets
             (code, name, category, brand, model, serial_number, processor, ram, storage, os,
              room_id, desk_number, purchase_date, warranty_end, `condition`, status, notes,
              layout_x, layout_y)
             VALUES
             (:code, :name, :category, :brand, :model, :serial_number, :processor, :ram, :storage, :os,
              :room_id, :desk_number, :purchase_date, :warranty_end, :condition, :status, :notes,
              :layout_x, :layout_y)"
        );
        $stmt->execute($this->mapData($data));
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE assets SET
             code = :code, name = :name, category = :category, brand = :brand, model = :model,
             serial_number = :serial_number, processor = :processor, ram = :ram, storage = :storage,
             os = :os, room_id = :room_id, desk_number = :desk_number, purchase_date = :purchase_date,
             warranty_end = :warranty_end, `condition` = :condition, status = :status, notes = :notes,
             layout_x = :layout_x, layout_y = :layout_y
             WHERE id = :id"
        );
        $mapped       = $this->mapData($data);
        $mapped[':id'] = $id;
        return $stmt->execute($mapped);
    }

    /** Soft delete: set status & condition ke 'dihapus' */
    public function softDelete(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE assets SET status = 'dihapus', `condition` = 'dihapus' WHERE id = ?"
        );
        return $stmt->execute([$id]);
    }

    // ── Statistik ─────────────────────────────────────────────────────────

    /** Jumlah per kondisi, dikelompokkan per ruangan */
    public function countByConditionPerRoom(): array
    {
        $stmt = $this->db->query(
            "SELECT r.name AS room_name, a.condition, COUNT(*) AS total
             FROM assets a
             JOIN rooms r ON r.id = a.room_id
             WHERE a.status = 'aktif'
             GROUP BY a.room_id, a.condition
             ORDER BY r.name, a.condition"
        );
        return $stmt->fetchAll();
    }

    /** Statistik ringkas kondisi */
    public function conditionSummary(): array
    {
        $stmt = $this->db->query(
            "SELECT `condition`, COUNT(*) AS total FROM assets
             WHERE status != 'dihapus'
             GROUP BY `condition`"
        );
        return $stmt->fetchAll();
    }

    /** Aset yang garansinya habis dalam N hari ke depan */
    public function expiringWarranty(int $days = 30): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, r.name AS room_name FROM assets a
             LEFT JOIN rooms r ON r.id = a.room_id
             WHERE a.warranty_end IS NOT NULL
               AND a.warranty_end <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
               AND a.warranty_end >= CURDATE()
               AND a.status = 'aktif'
             ORDER BY a.warranty_end ASC"
        );
        $stmt->execute([$days]);
        return $stmt->fetchAll();
    }

    // ── Helper ────────────────────────────────────────────────────────────

    private function mapData(array $d): array
    {
        return [
            ':code'          => strtoupper(trim($d['code'])),
            ':name'          => $d['name'],
            ':category'      => $d['category'],
            ':brand'         => $d['brand']          ?: null,
            ':model'         => $d['model']          ?: null,
            ':serial_number' => $d['serial_number']  ?: null,
            ':processor'     => $d['processor']      ?: null,
            ':ram'           => $d['ram']             ?: null,
            ':storage'       => $d['storage']         ?: null,
            ':os'            => $d['os']              ?: null,
            ':room_id'       => $d['room_id']        ?: null,
            ':desk_number'   => $d['desk_number']    ?: null,
            ':purchase_date' => $d['purchase_date']  ?: null,
            ':warranty_end'  => $d['warranty_end']   ?: null,
            ':condition'     => $d['condition'],
            ':status'        => $d['status']         ?? 'aktif',
            ':notes'         => $d['notes']          ?: null,
            ':layout_x'      => isset($d['layout_x']) && $d['layout_x'] !== '' ? (int)$d['layout_x'] : null,
            ':layout_y'      => isset($d['layout_y']) && $d['layout_y'] !== '' ? (int)$d['layout_y'] : null,
        ];
    }
}
