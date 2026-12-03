<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * SoftwareModel — Modul 6 Manajemen Perangkat Lunak.
 */
class SoftwareModel
{
    private PDO $db;

    public const LICENSE_TYPES    = ['freeware', 'open_source', 'proprietary', 'educational', 'trial'];
    public const INSTALL_STATUSES = ['terpasang', 'belum_terpasang', 'perlu_update'];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ── Daftar Software ──────────────────────────────────────────────────

    public function findAll(string $search = ''): array
    {
        $sql    = "SELECT * FROM softwares";
        $params = [];
        if ($search !== '') {
            $like     = '%' . $search . '%';
            $sql     .= " WHERE name LIKE ? OR vendor LIKE ?";
            $params   = [$like, $like];
        }
        $sql .= " ORDER BY name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM softwares WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO softwares (name, version, license_type, license_expiry, vendor, notes)
             VALUES (:name, :version, :license_type, :license_expiry, :vendor, :notes)"
        );
        $stmt->execute([
            ':name'           => trim($data['name']),
            ':version'        => trim($data['version'] ?? '') ?: null,
            ':license_type'   => $data['license_type'],
            ':license_expiry' => ($data['license_expiry'] ?? '') ?: null,
            ':vendor'         => trim($data['vendor'] ?? '') ?: null,
            ':notes'          => trim($data['notes'] ?? '') ?: null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE softwares SET
             name = :name, version = :version, license_type = :license_type,
             license_expiry = :license_expiry, vendor = :vendor, notes = :notes
             WHERE id = :id"
        );
        return $stmt->execute([
            ':name'           => trim($data['name']),
            ':version'        => trim($data['version'] ?? '') ?: null,
            ':license_type'   => $data['license_type'],
            ':license_expiry' => ($data['license_expiry'] ?? '') ?: null,
            ':vendor'         => trim($data['vendor'] ?? '') ?: null,
            ':notes'          => trim($data['notes'] ?? '') ?: null,
            ':id'             => $id,
        ]);
    }

    public function isUsed(int $id): bool
    {
        $s1 = $this->db->prepare("SELECT COUNT(*) FROM asset_software WHERE software_id = ?");
        $s1->execute([$id]);
        $s2 = $this->db->prepare("SELECT COUNT(*) FROM course_software_requirements WHERE software_id = ?");
        $s2->execute([$id]);
        return ((int)$s1->fetchColumn() + (int)$s2->fetchColumn()) > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM softwares WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // ── Mata Kuliah & Kebutuhan Software ─────────────────────────────────

    public function allCourses(): array
    {
        return $this->db->query("SELECT * FROM courses WHERE is_active = 1 ORDER BY code ASC")->fetchAll();
    }

    public function createCourse(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO courses (code, name, lecturer, is_active) VALUES (?, ?, ?, 1)"
        );
        $stmt->execute([
            strtoupper(trim($data['code'])),
            trim($data['name']),
            trim($data['lecturer'] ?? '') ?: null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function allRequirements(): array
    {
        return $this->db->query(
            "SELECT csr.*, c.code AS course_code, c.name AS course_name,
                    s.name AS software_name, s.version AS software_version
             FROM course_software_requirements csr
             JOIN courses c ON c.id = csr.course_id
             JOIN softwares s ON s.id = csr.software_id
             ORDER BY c.code ASC, s.name ASC"
        )->fetchAll();
    }

    public function addRequirement(int $courseId, int $softwareId, string $notes = ''): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO course_software_requirements (course_id, software_id, notes)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE notes = VALUES(notes)"
        );
        $stmt->execute([$courseId, $softwareId, $notes ?: null]);
    }

    public function deleteRequirement(int $id): void
    {
        $this->db->prepare("DELETE FROM course_software_requirements WHERE id = ?")->execute([$id]);
    }

    // ── Checklist Software Per Komputer ──────────────────────────────────

    public function assetChecklist(int $assetId): array
    {
        $stmt = $this->db->prepare(
            "SELECT s.id AS software_id, s.name AS software_name, s.version AS latest_version,
                    s.license_type, asw.install_status, asw.installed_version,
                    asw.install_date, asw.notes
             FROM softwares s
             LEFT JOIN asset_software asw ON asw.software_id = s.id AND asw.asset_id = ?
             ORDER BY s.name ASC"
        );
        $stmt->execute([$assetId]);
        return $stmt->fetchAll();
    }

    public function upsertAssetSoftware(
        int $assetId,
        int $softwareId,
        string $status,
        string $installedVersion = '',
        string $installDate = '',
        string $notes = ''
    ): void {
        $stmt = $this->db->prepare(
            "INSERT INTO asset_software (asset_id, software_id, install_status, installed_version, install_date, notes)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               install_status = VALUES(install_status),
               installed_version = VALUES(installed_version),
               install_date = VALUES(install_date),
               notes = VALUES(notes)"
        );
        $stmt->execute([
            $assetId,
            $softwareId,
            $status,
            $installedVersion ?: null,
            $installDate ?: null,
            $notes ?: null,
        ]);
    }

    /** Aksi massal: tandai software terpasang untuk semua PC/laptop aktif di satu ruangan */
    public function bulkMarkInstalledForRoom(int $roomId, int $softwareId, string $installedVersion = ''): int
    {
        $stmt = $this->db->prepare(
            "SELECT id FROM assets
             WHERE room_id = ? AND status = 'aktif' AND category IN ('pc', 'laptop')"
        );
        $stmt->execute([$roomId]);
        $assetIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($assetIds)) {
            return 0;
        }

        $today = date('Y-m-d');
        $ins   = $this->db->prepare(
            "INSERT INTO asset_software (asset_id, software_id, install_status, installed_version, install_date)
             VALUES (?, ?, 'terpasang', ?, ?)
             ON DUPLICATE KEY UPDATE
               install_status = 'terpasang',
               installed_version = COALESCE(NULLIF(VALUES(installed_version), ''), installed_version),
               install_date = VALUES(install_date)"
        );

        foreach ($assetIds as $aid) {
            $ins->execute([(int)$aid, $softwareId, $installedVersion ?: null, $today]);
        }

        return count($assetIds);
    }

    /**
     * PC yang belum memenuhi kebutuhan praktikum per mata kuliah & ruangan.
     * Menggunakan LEFT JOIN antara kebutuhan mata kuliah dan software terpasang.
     */
    public function unmetComputers(int $courseId, ?int $roomId = null): array
    {
        $params = [$courseId];
        $roomSql = '';
        if ($roomId !== null && $roomId > 0) {
            $roomSql  = ' AND a.room_id = ?';
            $params[] = $roomId;
        }

        $sql = "SELECT a.id AS asset_id, a.code AS asset_code, a.name AS asset_name,
                       a.desk_number, r.code AS room_code, r.name AS room_name,
                       s.name AS software_name, s.version AS required_version,
                       COALESCE(asw.install_status, 'belum_terpasang') AS current_status,
                       asw.installed_version
                FROM assets a
                LEFT JOIN rooms r ON r.id = a.room_id
                JOIN course_software_requirements csr ON csr.course_id = ?
                JOIN softwares s ON s.id = csr.software_id
                LEFT JOIN asset_software asw
                       ON asw.asset_id = a.id
                      AND asw.software_id = csr.software_id
                WHERE a.status = 'aktif'
                  AND a.category IN ('pc', 'laptop')
                  {$roomSql}
                  AND (asw.id IS NULL OR asw.install_status != 'terpasang')
                ORDER BY r.code ASC, a.code ASC, s.name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
