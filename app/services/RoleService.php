<?php
declare(strict_types=1);

final class RoleService
{
    public function __construct(
        private PDO $db,
        private RoleModel $model
    ) {
    }

    public function save(array $data): int
    {
        $id = (int) ($data['id'] ?? 0);
        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));

        $permissionIds = $data['permission_ids'] ?? [];

        if (!is_array($permissionIds)) {
            throw new InvalidArgumentException('Liste de permissions invalide.');
        }

        if ($code === '' || !preg_match('/^[A-Z0-9_-]{2,60}$/', $code)) {
            throw new InvalidArgumentException(
                'Le code doit contenir entre 2 et 60 caractères : lettres, chiffres, tirets ou underscores.'
            );
        }

        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('Le nom du rôle est obligatoire et limité à 100 caractères.');
        }

        if (mb_strlen($description) > 255) {
            throw new InvalidArgumentException('La description ne peut pas dépasser 255 caractères.');
        }

        if ($id > 0) {
            $existing = $this->model->find($id);

            if (!$existing) {
                throw new RuntimeException('Le rôle demandé est introuvable.');
            }

            if ((int) $existing['is_system'] === 1) {
                throw new RuntimeException('Le rôle système ADMIN ne peut pas être modifié.');
            }
        }

        $permissionIds = array_values(array_unique(array_filter(
            array_map(
                static fn ($value): int => filter_var($value, FILTER_VALIDATE_INT) ?: 0,
                $permissionIds
            ),
            static fn (int $value): bool => $value > 0
        )));

        $this->validatePermissions($permissionIds);

        try {
            $this->db->beginTransaction();

            if ($id > 0) {
                $this->model->update(
                    $id,
                    $code,
                    $name,
                    $description !== '' ? $description : null
                );
            } else {
                $id = $this->model->create(
                    $code,
                    $name,
                    $description !== '' ? $description : null
                );
            }

            $this->model->syncPermissions($id, $permissionIds);

            $this->db->commit();

            return $id;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    private function validatePermissions(array $permissionIds): void
    {
        if ($permissionIds === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($permissionIds), '?'));

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM permissions WHERE id IN ($placeholders)"
        );

        $stmt->execute($permissionIds);

        if ((int) $stmt->fetchColumn() !== count($permissionIds)) {
            throw new InvalidArgumentException('Une ou plusieurs permissions sélectionnées sont invalides.');
        }
    }
}
