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
        $editArticle = null;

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
                        redirectArticles(['success' => $id === null ? 'created' : 'updated']);
                    case 'toggle':
                        $this->model->toggle((int) ($_POST['id'] ?? 0));
                        redirectArticles(['success' => 'status']);
                    case 'family':
                        $name = trim((string) ($_POST['name'] ?? ''));
                        if ($name === '' || mb_strlen($name) > 120) throw new InvalidArgumentException('Nom de famille obligatoire (120 caractères maximum).');
                        $this->model->createFamily($name, trim((string) ($_POST['description'] ?? '')));
                        redirectArticles(['success' => 'family']);
                    case 'category':
                        $familyId = (int) ($_POST['family_id'] ?? 0);
                        $name = trim((string) ($_POST['name'] ?? ''));
                        if ($familyId < 1 || $name === '' || mb_strlen($name) > 120) throw new InvalidArgumentException('Famille et nom de catégorie obligatoires.');
                        $this->model->createCategory($familyId, $name, trim((string) ($_POST['description'] ?? '')));
                        redirectArticles(['success' => 'category']);
                    case 'unit':
                        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
                        $name = trim((string) ($_POST['name'] ?? ''));
                        $symbol = trim((string) ($_POST['symbol'] ?? ''));
                        if ($code === '' || $name === '' || $symbol === '' || mb_strlen($code) > 20 || mb_strlen($name) > 80 || mb_strlen($symbol) > 20) {
                            throw new InvalidArgumentException('Code, nom et symbole de l’unité sont obligatoires.');
                        }
                        $this->model->createUnit($code, $name, $symbol);
                        redirectArticles(['success' => 'unit']);
                    default:
                        throw new InvalidArgumentException('Action non reconnue.');
                }
            } catch (PDOException $exception) {
                $error = str_contains($exception->getMessage(), 'Duplicate entry')
                    ? 'Cette valeur existe déjà. Vérifiez les doublons.'
                    : 'Une erreur de base de données est survenue. Vérifiez les informations saisies.';
            } catch (Throwable $exception) {
                $error = $exception->getMessage();
            }
        }

        if (isset($_GET['edit'])) {
            $editArticle = $this->model->find((int) $_GET['edit']);
            if (!$editArticle) $error = 'Article introuvable.';
        }

        $successMessages = [
            'created' => 'Article créé avec succès.',
            'updated' => 'Article modifié avec succès.',
            'status' => 'État de l’article mis à jour.',
            'family' => 'Famille créée avec succès.',
            'category' => 'Catégorie créée avec succès.',
            'unit' => 'Unité créée avec succès.',
        ];
        $message = $successMessages[(string) ($_GET['success'] ?? '')] ?? '';

        return [
            'articles' => $this->model->all(trim((string) ($_GET['q'] ?? '')), (string) ($_GET['status'] ?? 'all')),
            'families' => $this->model->families(),
            'categories' => $this->model->categories(),
            'units' => $this->model->units(),
            'editArticle' => $editArticle,
            'message' => $message,
            'error' => $error,
            'search' => trim((string) ($_GET['q'] ?? '')),
            'status' => (string) ($_GET['status'] ?? 'all'),
        ];
    }
}
