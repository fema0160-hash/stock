<?php
declare(strict_types=1);

final class UserController
{
    public function __construct(
        private PDO $db,
        private UserModel $model,
        private UserService $service
    ) {
    }

    public function handle(): array
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if (
            $userId <= 0 ||
            !authHasPermission($this->db, $userId, 'users.view')
        ) {
            http_response_code(403);
            exit('Accès refusé : permission insuffisante.');
        }

        $errors = [];
        $success = null;
        $editingUser = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!authHasPermission($this->db, $userId, 'users.manage')) {
                http_response_code(403);
                exit('Accès refusé : permission insuffisante.');
            }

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
                    $savedUserId = $this->service->save($_POST);

                    header('Location: users.php?saved=1&user_id=' . $savedUserId);
                    exit;
                } catch (PDOException $exception) {
                    if ((string) $exception->getCode() === '23000') {
                        $errors[] = 'Ce nom d’utilisateur ou cette adresse e-mail existe déjà.';
                    } else {
                        $errors[] = 'Erreur lors de l’enregistrement de l’utilisateur.';
                    }
                } catch (Throwable $exception) {
                    $errors[] = $exception->getMessage();
                }
            } elseif ($action === 'toggle_status') {
                try {
                    $targetId = (int) ($_POST['user_id'] ?? 0);
                    $active = (string) ($_POST['is_active'] ?? '') === '1';

                    $this->service->setActive(
                        $targetId,
                        $active,
                        $userId
                    );

                    header('Location: users.php?status_updated=1');
                    exit;
                } catch (Throwable $exception) {
                    $errors[] = $exception->getMessage();
                }
            } else {
                $errors[] = 'Action non reconnue.';
            }
        }

        if (isset($_GET['saved'])) {
            $success = 'L’utilisateur a été enregistré avec succès.';
        } elseif (isset($_GET['status_updated'])) {
            $success = 'Le statut de l’utilisateur a été mis à jour.';
        }

        $editId = filter_var(
            $_GET['edit'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($editId && $editId > 0) {
            $editingUser = $this->model->find((int) $editId);

            if (!$editingUser) {
                $errors[] = 'L’utilisateur demandé est introuvable.';
            } elseif (!authHasPermission($this->db, $userId, 'users.manage')) {
                $errors[] = 'Vous ne disposez pas des droits pour modifier cet utilisateur.';
                $editingUser = null;
            }
        }

        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? 'all');

        if (!in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        return [
            'users' => $this->model->all($search, $status),
            'roles' => $this->model->roles(),
            'editingUser' => $editingUser,
            'errors' => $errors,
            'success' => $success,
            'search' => $search,
            'status' => $status,
            'currentUserId' => $userId,
            'canManage' => authHasPermission($this->db, $userId, 'users.manage'),
        ];
    }
}