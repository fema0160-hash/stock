<?php
declare(strict_types=1);

class StockController
{
    public function __construct(
        private PDO $db,
        private StockModel $model,
        private StockService $service
    ) {}

    public function handle(): array
    {
        $error = null;

        $view = (string)($_GET['view'] ?? 'overview');

        if (!in_array($view, ['overview', 'history', 'new'], true)) {
            $view = 'overview';
        }

        $search = trim((string)($_GET['q'] ?? ''));

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $view = 'new';

            try {
                $token = (string)($_POST['csrf_token'] ?? '');

                if (
                    !isset($_SESSION['csrf_token']) ||
                    !hash_equals($_SESSION['csrf_token'], $token)
                ) {
                    throw new RuntimeException(
                        'Session expirée. Rechargez la page.'
                    );
                }

                $type = strtoupper((string)($_POST['type'] ?? ''));
                $reason = strtoupper((string)($_POST['reason'] ?? 'STANDARD'));

                $lines = [];

                $ids = $_POST['article_id'] ?? [];
                $quantities = $_POST['quantity'] ?? [];
                $costs = $_POST['unit_cost'] ?? [];

                foreach ($ids as $i => $id) {
                    if ((int)$id > 0) {
                        $lines[] = [
                            'article_id' => (int)$id,
                            'quantity' => $quantities[$i] ?? '',
                            'unit_cost' => $costs[$i] ?? '0',
                        ];
                    }
                }

                $uid = (int)(
                    $_SESSION['user_id']
                    ?? $_SESSION['user']['id']
                    ?? 0
                );

                $ref = $this->service->createMovement(
                    $type,
                    $reason,
                    $_POST['document_reference'] ?? null,
                    $_POST['note'] ?? null,
                    $lines,
                    $uid
                );

                header(
                    'Location: stock.php?view=history&success=' .
                    rawurlencode($ref)
                );
                exit;

            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }

        return [
            'view' => $view,
            'search' => $search,
            'error' => $error,

            'message' => isset($_GET['success'])
                ? 'Mouvement ' . (string)$_GET['success'] . ' enregistré.'
                : null,

            'indicators' => $this->model->indicators(),
            'articles' => $this->model->activeArticles(),
            'overview' => $this->model->overview($search),
            'movements' => $this->model->movements(200),

            'selectedMovement' => isset($_GET['id'])
                ? $this->model->movementDetails((int)$_GET['id'])
                : null,
        ];
    }
}
