<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * UserModel — operasi CRUD pengguna.
 */
class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function findAll(int $limit = 50, int $offset = 0, string $search = ''): array
    {
        $sql    = "SELECT id, username, name, email, role, is_active, created_at FROM users";
        $params = [];

        if ($search !== '') {
            $sql   .= " WHERE username LIKE ? OR name LIKE ? OR email LIKE ?";
            $like   = '%' . $search . '%';
            $params = [$like, $like, $like];
        }

        $sql .= " ORDER BY name ASC LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count(string $search = ''): int
    {
        $sql    = "SELECT COUNT(*) FROM users";
        $params = [];

        if ($search !== '') {
            $sql   .= " WHERE username LIKE ? OR name LIKE ? OR email LIKE ?";
            $like   = '%' . $search . '%';
            $params = [$like, $like, $like];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO users (username, password, name, email, role, is_active)
             VALUES (:username, :password, :name, :email, :role, :is_active)"
        );
        $stmt->execute([
            ':username'  => $data['username'],
            ':password'  => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            ':name'      => $data['name'],
            ':email'     => $data['email'],
            ':role'      => $data['role'],
            ':is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields  = "name = :name, email = :email, role = :role, is_active = :is_active";
        $params  = [
            ':name'      => $data['name'],
            ':email'     => $data['email'],
            ':role'      => $data['role'],
            ':is_active' => !empty($data['is_active']) ? 1 : 0,
            ':id'        => $id,
        ];

        // Password diperbarui hanya jika ada isian
        if (!empty($data['password'])) {
            $fields           .= ', password = :password';
            $params[':password'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }

        $stmt = $this->db->prepare("UPDATE users SET {$fields} WHERE id = :id");
        return $stmt->execute($params);
    }

    public function updateProfile(int $id, array $data): bool
    {
        $fields = "name = :name, email = :email";
        $params = [':name' => $data['name'], ':email' => $data['email'], ':id' => $id];

        if (!empty($data['password'])) {
            $fields           .= ', password = :password';
            $params[':password'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }

        $stmt = $this->db->prepare("UPDATE users SET {$fields} WHERE id = :id");
        return $stmt->execute($params);
    }

    /** Soft delete: nonaktifkan akun, bukan hapus fisik */
    public function deactivate(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function activate(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET is_active = 1 WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
