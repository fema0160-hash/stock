<?php
declare(strict_types=1);

final class UserService
{
    public function __construct(
        private PDO $db,
        private UserModel $model
    ) {
    }

    public function save(array $data): int
    {
        $id = (int) ($data['id'] ?? 0);
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $username = trim((string) ($data['username'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $roleIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($data['role_ids'] ?? [])),
            static fn (int $roleId): bool => $roleId > 0
        )));

        if ($fullName === '' || mb_strlen($fullName) > 160) {
            throw new InvalidArgumentException('Le nom complet est obligatoire et limité à 160 caractères.');
        }

        if ($username === '' || mb_strlen($username) > 80) {
            throw new InvalidArgumentException('Le nom d’utilisateur est obligatoire et limité à 80 caractères.');
        }

        if (!preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
            throw new InvalidArgumentException('Le nom d’utilisateur contient des caractères non autorisés.');
        }

        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) {
            throw new InvalidArgumentException('Adresse e-mail invalide.');
        }

        if ($this->model->usernameExists($username, $id)) {
            throw new InvalidArgumentException('Ce nom d’utilisateur existe déjà.');
        }

        if ($this->model->emailExists($email, $id)) {
            throw new InvalidArgumentException('Cette adresse e-mail est déjà utilisée.');
        }

        if ($id === 0 && strlen($password) < 8) {
            throw new InvalidArgumentException('Le mot de passe doit contenir au moins 8 caractères.');
        }

        if ($id > 0 && $this->model->find($id) === null) {
            throw new InvalidArgumentException('Utilisateur introuvable.');
        }

        if ($roleIds === []) {
            throw new InvalidArgumentException('Attribuez au moins un rôle à cet utilisateur.');
        }

        $availableRoles = array_map('intval', array_column($this->model->roles(), 'id'));

        foreach ($roleIds as $roleId) {
            if (!in_array($roleId, $availableRoles, true)) {
                throw new InvalidArgumentException('Un des rôles sélectionnés est invalide.');
            }
        }

        $userData = [
            'full_name' => $fullName,
            'username' => $username,
            'email' => $email,
            'password_hash' => $password !== ''
                ? password_hash($password, PASSWORD_DEFAULT)
                : '',
        ];

        try {
            $this->db->beginTransaction();

            if ($id > 0) {
                $this->model->update($id, $userData);
                $userId = $id;
            } else {
                $userId = $this->model->create($userData);
            }

            $this->model->syncRoles($userId, $roleIds);

            $this->db->commit();

            return $userId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function setActive(int $id, bool $active, int $currentUserId): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Utilisateur invalide.');
        }

        if (!$active && $id === $currentUserId) {
            throw new InvalidArgumentException('Vous ne pouvez pas désactiver votre propre compte.');
        }

        if ($this->model->find($id) === null) {
            throw new InvalidArgumentException('Utilisateur introuvable.');
        }

        $this->model->setActive($id, $active);
    }
}