<?php
declare(strict_types=1);

final class RoleController
{
    public function __construct(
        private PDO $db,
        private RoleModel $model,
        private RoleService $service
    ) {
    }

    public function handle(): array
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0 || !authHasPermission($this->db, $userId, 'roles.manage')) {
            http_response_code(403);
            exit('Accès refusé : permission insuffisante.');
        }

        $errors = [];
        $success = null;
        $editingRole = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = (string) ($_POST['csrf_token'] ?? '');

            if (
                empty($_SESSION['csrf_token']) ||
                !hash_equals((string) $_SESSION['csrf_token'], $token)
            ) {
                http_response_code(419);
                exit('Votre session a expiré. Veuillez actualiser la page.');
            }

            $action = (string) ($_POST['action'] ?? '');

            if ($action === 'save') {
                try {
                    $roleId = $this->service->save($_POST);

                    header('Location: roles.php?saved=1&role_id=' . $roleId);
                    exit;
                } catch (PDOException $exception) {
                    if ((string) $exception->getCode() === '23000') {
                        $errors[] = 'Ce code ou ce nom de rôle existe déjà.';
                    } else {
                        $errors[] = 'Erreur lors de l’enregistrement du rôle.';
                    }
                } catch (Throwable $exception) {
                    $errors[] = $exception->getMessage();
                }
            } else {
                $errors[] = 'Action non reconnue.';
            }
        }

        if (isset($_GET['saved'])) {
            $success = 'Le rôle a été enregistré avec succès.';
        }

        $editId = filter_var(
            $_GET['edit'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($editId && $editId > 0) {
            $editingRole = $this->model->find((int) $editId);

            if (!$editingRole) {
                $errors[] = 'Le rôle demandé est introuvable.';
            } elseif ((int) $editingRole['is_system'] === 1) {
                $errors[] = 'Le rôle système ADMIN ne peut pas être modifié.';
                $editingRole = null;
            }
        }

        return [
            'roles' => $this->model->all(),
            'permissionsByModule' => $this->model->permissionsByModule(),
            'editingRole' => $editingRole,
            'errors' => $errors,
            'success' => $success,
        ];
    }
}