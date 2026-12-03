<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * SparepartModel — Modul 9 Stok Sparepart & Transaksi Stok.
 */
class SparepartModel
{
    private PDO $db;

    public const TX_TYPES = ['masuk', 'keluar', 'penyesuaian'];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function count(string $search = '', bool $lowOnly = false): int
    {
        [$where, $params] = $this->buildWhere($search, $lowOnly);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM spareparts {$where}");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function paginate(int $limit, int $offset, string $search = '', bool $lowOnly = false): array
    {
        [$where, $params] = $this->buildWhere($search, $lowOnly);
        $sql = "SELECT * FROM spareparts {$where}
                ORDER BY (stock <= min_stock) DESC, name ASC
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findAll(): array
    {
        return $this->db->query("SELECT * FROM spareparts ORDER BY name ASC")->fetchAll();
    }

    public function lowStock(): array
    {
        return $this->db->query(
            "SELECT * FROM spareparts WHERE stock <= min_stock ORDER BY stock ASC, name ASC"
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM spareparts WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $this->db->beginTransaction();
        try {
            $initialStock = max(0, (int)($data['stock'] ?? 0));
            $stmt = $this->db->prepare(
                "INSERT INTO spareparts (code, name, category, unit, stock, min_stock, unit_price, notes)
                 VALUES (:code, :name, :category, :unit, :stock, :min_stock, :unit_price, :notes)"
            );
            $stmt->execute([
                ':code'       => strtoupper(trim($data['code'])),
                ':name'       => trim($data['name']),
                ':category'   => trim($data['category'] ?? '') ?: null,
                ':unit'       => trim($data['unit'] ?? 'pcs') ?: 'pcs',
                ':stock'      => $initialStock,
                ':min_stock'  => max(0, (int)($data['min_stock'] ?? 0)),
                ':unit_price' => (float)($data['unit_price'] ?? 0),
                ':notes'      => trim($data['notes'] ?? '') ?: null,
            ]);
            $id = (int)$this->db->lastInsertId();

            if ($initialStock > 0) {
                $this->db->prepare(
                    "INSERT INTO sparepart_transactions
                     (sparepart_id, type, quantity, stock_before, stock_after, reference, notes, user_id)
                     VALUES (?, 'masuk', ?, 0, ?, 'STOK-AWAL', 'Stok awal saat tambah sparepart', ?)"
                )->execute([$id, $initialStock, $initialStock, $data['user_id'] ?? null]);
            }

            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $data): bool
    {
        // Stok hanya diubah melalui transaksi, bukan langsung di form edit
        $stmt = $this->db->prepare(
            "UPDATE spareparts SET
             code = :code, name = :name, category = :category, unit = :unit,
             min_stock = :min_stock, unit_price = :unit_price, notes = :notes
             WHERE id = :id"
        );
        return $stmt->execute([
            ':code'       => strtoupper(trim($data['code'])),
            ':name'       => trim($data['name']),
            ':category'   => trim($data['category'] ?? '') ?: null,
            ':unit'       => trim($data['unit'] ?? 'pcs') ?: 'pcs',
            ':min_stock'  => max(0, (int)($data['min_stock'] ?? 0)),
            ':unit_price' => (float)($data['unit_price'] ?? 0),
            ':notes'      => trim($data['notes'] ?? '') ?: null,
            ':id'         => $id,
        ]);
    }

    public function hasUsage(int $id): bool
    {
        $s1 = $this->db->prepare("SELECT COUNT(*) FROM sparepart_transactions WHERE sparepart_id = ?");
        $s1->execute([$id]);
        $s2 = $this->db->prepare("SELECT COUNT(*) FROM maintenance_spareparts WHERE sparepart_id = ?");
        $s2->execute([$id]);
        return ((int)$s1->fetchColumn() + (int)$s2->fetchColumn()) > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM spareparts WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Catat transaksi stok (masuk / keluar / penyesuaian) dalam satu transaksi DB.
     * Memakai SELECT ... FOR UPDATE untuk mencegah race condition dan stok minus.
     */
    public function recordTransaction(
        int $sparepartId,
        string $type,
        int $quantity,
        ?int $userId,
        string $reference = '',
        string $notes = ''
    ): void {
        if (!in_array($type, self::TX_TYPES, true)) {
            throw new \InvalidArgumentException('Jenis transaksi tidak valid.');
        }

        $this->db->beginTransaction();
        try {
            // Kunci baris sparepart selama transaksi berlangsung
            $stmt = $this->db->prepare("SELECT stock, name FROM spareparts WHERE id = ? FOR UPDATE");
            $stmt->execute([$sparepartId]);
            $sp = $stmt->fetch();
            if (!$sp) {
                throw new \RuntimeException('Sparepart tidak ditemukan.');
            }

            $before = (int)$sp['stock'];
            if ($type === 'masuk') {
                if ($quantity <= 0) {
                    throw new \RuntimeException('Jumlah barang masuk harus lebih dari 0.');
                }
                $after  = $before + $quantity;
                $txQty  = $quantity;
            } elseif ($type === 'keluar') {
                if ($quantity <= 0) {
                    throw new \RuntimeException('Jumlah barang keluar harus lebih dari 0.');
                }
                if ($before < $quantity) {
                    throw new \RuntimeException("Stok {$sp['name']} tidak mencukupi (tersedia: {$before}, diminta: {$quantity}).");
                }
                $after  = $before - $quantity;
                $txQty  = $quantity;
            } else {
                // penyesuaian: quantity adalah stok akhir hasil opname (>= 0)
                if ($quantity < 0) {
                    throw new \RuntimeException('Stok hasil penyesuaian tidak boleh negatif.');
                }
                $after = $quantity;
                $txQty = abs($after - $before);
            }

            $this->db->prepare("UPDATE spareparts SET stock = ? WHERE id = ?")
                     ->execute([$after, $sparepartId]);

            $this->db->prepare(
                "INSERT INTO sparepart_transactions
                 (sparepart_id, type, quantity, stock_before, stock_after, reference, notes, user_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            )->execute([
                $sparepartId,
                $type,
                $txQty,
                $before,
                $after,
                $reference ?: null,
                $notes ?: null,
                $userId,
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function transactions(int $sparepartId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            "SELECT st.*, u.name AS user_name
             FROM sparepart_transactions st
             LEFT JOIN users u ON u.id = st.user_id
             WHERE st.sparepart_id = ?
             ORDER BY st.created_at DESC, st.id DESC
             LIMIT " . (int)$limit
        );
        $stmt->execute([$sparepartId]);
        return $stmt->fetchAll();
    }

    private function buildWhere(string $search, bool $lowOnly): array
    {
        $where  = [];
        $params = [];
        if ($search !== '') {
            $like     = '%' . $search . '%';
            $where[]  = "(code LIKE ? OR name LIKE ? OR category LIKE ?)";
            $params   = [$like, $like, $like];
        }
        if ($lowOnly) {
            $where[] = "stock <= min_stock";
        }
        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }
}
