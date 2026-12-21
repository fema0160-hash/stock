<?php
declare(strict_types=1);

final class RoleModel
{
    public function __construct(private PDO $db)
    {
    }

    public function all(): array
    {
        $sql = "
            SELECT
                r.id,
                r.code,
                r.name,
                r.description,
                r.is_system,
                r.created_at,
                COUNT(DISTINCT ur.user_id) AS users_count,
                COUNT(DISTINCT rp.permission_id) AS permissions_count
            FROM roles r
            LEFT JOIN user_roles ur ON ur.role_id = r.id
            LEFT JOIN role_permissions rp ON rp.role_id = r.id
            GROUP BY
                r.id,
                r.code,
                r.name,
                r.description,
                r.is_system,
                r.created_at
            ORDER BY r.is_system DESC, r.name ASC
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function permissionsByModule(): array
    {
        $sql = "
            SELECT id, code, module, name, description
            FROM permissions
            ORDER BY module ASC, name ASC
        ";

        $permissions = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];

        foreach ($permissions as $permission) {
            $module = (string) $permission['module'];
            $grouped[$module][] = $permission;
        }

        return $grouped;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT id, code, name, description, is_system
            FROM roles
            WHERE id = :id
            LIMIT 1
        ");

        $stmt->execute(['id' => $id]);
        $role = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$role) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT permission_id
            FROM role_permissions
            WHERE role_id = :role_id
            ORDER BY permission_id ASC
        ");

        $stmt->execute(['role_id' => $id]);

        $role['permission_ids'] = array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );

        return $role;
    }

    public function create(
        string $code,
        string $name,
        ?string $description
    ): int {
        $stmt = $this->db->prepare("
            INSERT INTO roles (code, name, description, is_system)
            VALUES (:code, :name, :description, 0)
        ");

        $stmt->execute([
            'code' => $code,
            'name' => $name,
            'description' => $description,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(
        int $id,
        string $code,
        string $name,
        ?string $description
    ): bool {
        $stmt = $this->db->prepare("
            UPDATE roles
            SET
                code = :code,
                name = :name,
                description = :description
            WHERE id = :id
              AND is_system = 0
        ");

        return $stmt->execute([
            'id' => $id,
            'code' => $code,
            'name' => $name,
            'description' => $description,
        ]);
    }

    public function syncPermissions(int $roleId, array $permissionIds): void
    {
        $delete = $this->db->prepare("
            DELETE FROM role_permissions
            WHERE role_id = :role_id
        ");

        $delete->execute(['role_id' => $roleId]);

        if ($permissionIds === []) {
            return;
        }

        $insert = $this->db->prepare("
            INSERT INTO role_permissions (role_id, permission_id)
            VALUES (:role_id, :permission_id)
        ");

        foreach (array_unique($permissionIds) as $permissionId) {
            $insert->execute([
                'role_id' => $roleId,
                'permission_id' => (int) $permissionId,
            ]);
        }
    }
}
