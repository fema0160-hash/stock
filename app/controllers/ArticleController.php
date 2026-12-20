<?php
declare(strict_types=1);

final class ArticleController
{
    public function __construct(
        private PDO $db,
        private ArticleModel $model,
        private ArticleService $service
    ) {}

    public function handle(): array
    {
        $message = '';
        $error = '';
        $view = (string) ($_GET['view'] ?? 'catalog');
        $allowedViews = ['catalog', 'references', 'manage', 'new'];
        if (!in_array($view, $allowedViews, true)) {
            $view = 'catalog';
        }

        $type = (string) ($_GET['type'] ?? '');
        $allowedTypes = ['family', 'category', 'unit'];
        if (!in_array($type, $allowedTypes, true)) {
            $type = '';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = (string) ($_POST['csrf_token'] ?? '');
            if (!hash_equals((string) $_SESSION['csrf_token'], $token)) {
                http_response_code(419);
                throw new RuntimeException('Session expirée. Rechargez la page puis réessayez.');
            }

            $action = (string) ($_POST['action'] ?? '');
            try {
                switch ($action) {
                    case 'save':
                        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
                        $this->service->save($_POST, $id);
                        redirectArticles(['view' => 'catalog', 'success' => $id === null ? 'created' : 'updated']);

                    case 'toggle':
                        $this->model->toggle((int) ($_POST['id'] ?? 0));
                        redirectArticles(['view' => 'catalog', 'success' => 'status']);

                    case 'reference_save':
                        $referenceType = (string) ($_POST['type'] ?? '');
                        $referenceId = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
                        $this->model->saveReference($referenceType, $_POST, $referenceId);
                        redirectArticles(['view' => 'manage', 'type' => $referenceType, 'success' => $referenceId === null ? 'reference_created' : 'reference_updated']);

                    case 'reference_toggle':
                        $referenceType = (string) ($_POST['type'] ?? '');
                        $this->model->toggleReference($referenceType, (int) ($_POST['id'] ?? 0));
                        redirectArticles(['view' => 'manage', 'type' => $referenceType, 'success' => 'reference_status']);

                    default:
                        throw new InvalidArgumentException('Action non reconnue.');
                }
            } catch (PDOException $exception) {
                $error = str_contains($exception->getMessage(), 'Duplicate entry')
                    ? 'Cette valeur existe déjà. Vérifiez les doublons.'
                    : 'Modification impossible : cette référence peut être utilisée par des articles ou contenir des données liées.';
            } catch (Throwable $exception) {
                $error = $exception->getMessage();
            }
        }

        $editArticle = null;
        if ($view === 'new' && isset($_GET['edit'])) {
            $editArticle = $this->model->find((int) $_GET['edit']);
            if (!$editArticle) {
                $error = 'Article introuvable.';
            }
        }

        $editReference = null;
        if ($view === 'manage' && $type !== '' && isset($_GET['edit_ref'])) {
            $editReference = $this->model->findReference($type, (int) $_GET['edit_ref']);
            if (!$editReference) {
                $error = 'Référentiel introuvable.';
            }
        }

        $successMessages = [
            'created' => 'Article créé avec succès.',
            'updated' => 'Article modifié avec succès.',
            'status' => 'État de l’article mis à jour.',
            'reference_created' => 'Référentiel ajouté avec succès.',
            'reference_updated' => 'Référentiel modifié avec succès.',
            'reference_status' => 'État du référentiel mis à jour.',
        ];
        $message = $successMessages[(string) ($_GET['success'] ?? '')] ?? '';

        $search = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? 'all');
        if (!in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        $familiesById = [];
        foreach ($this->model->families(false) as $familyRow) {
            $familiesById[(int) $familyRow['id']] = $familyRow['name'];
        }

        return [
            'familiesById' => $familiesById,
            'view' => $view,
            'type' => $type,
            'articles' => $this->model->all($search, $status),
            'families' => $this->model->families(true),
            'allFamilies' => $this->model->families(false),
            'categories' => $this->model->categories(null, true),
            'units' => $this->model->units(true),
            'references' => $type !== '' ? $this->model->references($type) : [],
            'editArticle' => $editArticle,
            'editReference' => $editReference,
            'message' => $message,
            'error' => $error,
            'search' => $search,
            'status' => $status,
        ];
    }
}
