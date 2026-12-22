<?php
declare(strict_types=1);

final class UserModel
{
    public function __construct(private PDO $db)
    {
    }

    public function all(string $search = '', string $status = 'all'): array
    {
        $sql = "
            SELECT
                u.id,
                u.full_name,
                u.username,
                u.email,
                u.is_active,
                u.last_login_at,
                u.created_at,
                GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ', ') AS roles
            FROM users u
            LEFT JOIN user_roles ur ON ur.user_id = u.id
            LEFT JOIN roles r ON r.id = ur.role_id
            WHERE 1 = 1
        ";

        $params = [];

        if ($search !== '') {
            $sql .= " AND (
                u.full_name LIKE :search_name
                OR u.username LIKE :search_username
                OR u.email LIKE :search_email
            )";
            $term = '%' . $search . '%';
            $params['search_name'] = $term;
            $params['search_username'] = $term;
            $params['search_email'] = $term;
        }

        if ($status === 'active') {
            $sql .= " AND u.is_active = 1";
        } elseif ($status === 'inactive') {
            $sql .= " AND u.is_active = 0";
        }

        $sql .= "
            GROUP BY u.id, u.full_name, u.username, u.email,
                     u.is_active, u.last_login_at, u.created_at
            ORDER BY u.full_name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT id, full_name, username, email, is_active
            FROM users
            WHERE id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        $roles = $this->db->prepare("
            SELECT role_id
            FROM user_roles
            WHERE user_id = :user_id
        ");
        $roles->execute(['user_id' => $id]);

        $user['role_ids'] = array_map(
            'intval',
            $roles->fetchAll(PDO::FETCH_COLUMN)
        );

        return $user;
    }

    public function roles(): array
    {
        $stmt = $this->db->query("
            SELECT id, code, name
            FROM roles
            ORDER BY name ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function usernameExists(string $username, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare("
            SELECT 1
            FROM users
            WHERE username = :username
              AND id <> :exclude_id
            LIMIT 1
        ");
        $stmt->execute([
            'username' => $username,
            'exclude_id' => $excludeId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function emailExists(string $email, int $excludeId = 0): bool
    {
        if ($email === '') {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT 1
            FROM users
            WHERE email = :email
              AND id <> :exclude_id
            LIMIT 1
        ");
        $stmt->execute([
            'email' => $email,
            'exclude_id' => $excludeId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO users (
                full_name,
                username,
                email,
                password_hash,
                is_active,
                password_changed_at
            ) VALUES (
                :full_name,
                :username,
                :email,
                :password_hash,
                1,
                NOW()
            )
        ");

        $stmt->execute([
            'full_name' => $data['full_name'],
            'username' => $data['username'],
            'email' => $data['email'] !== '' ? $data['email'] : null,
            'password_hash' => $data['password_hash'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $sql = "
            UPDATE users
            SET full_name = :full_name,
                username = :username,
                email = :email
        ";

        $params = [
            'id' => $id,
            'full_name' => $data['full_name'],
            'username' => $data['username'],
            'email' => $data['email'] !== '' ? $data['email'] : null,
        ];

        if (!empty($data['password_hash'])) {
            $sql .= ",
                password_hash = :password_hash,
                password_changed_at = NOW()
            ";
            $params['password_hash'] = $data['password_hash'];
        }

        $sql .= " WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function syncRoles(int $userId, array $roleIds): void
    {
        $delete = $this->db->prepare(
            "DELETE FROM user_roles WHERE user_id = :user_id"
        );
        $delete->execute(['user_id' => $userId]);

        if ($roleIds === []) {
            return;
        }

        $insert = $this->db->prepare("
            INSERT INTO user_roles (user_id, role_id)
            VALUES (:user_id, :role_id)
        ");

        foreach ($roleIds as $roleId) {
            $insert->execute([
                'user_id' => $userId,
                'role_id' => $roleId,
            ]);
        }
    }

    public function setActive(int $id, bool $active): void
    {
        $stmt = $this->db->prepare("
            UPDATE users
            SET is_active = :is_active
            WHERE id = :id
        ");

        $stmt->execute([
            'is_active' => $active ? 1 : 0,
            'id' => $id,
        ]);
    }
}