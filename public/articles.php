<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/bootstrap.php';
require_once dirname(__DIR__) . '/app/models/ArticleModel.php';
require_once dirname(__DIR__) . '/app/services/ArticleService.php';
require_once dirname(__DIR__) . '/app/controllers/ArticleController.php';

try {
    $db = Database::getConnection();
    require_once dirname(__DIR__) . '/app/helpers/auth.php';
    authAuthorizeArticleRequest($db);
    $controller = new ArticleController($db, new ArticleModel($db), new ArticleService($db));
    extract($controller->handle(), EXTR_SKIP);
    require dirname(__DIR__) . '/app/views/articles/index.php';
} catch (Throwable $exception) {
    http_response_code(500);
    $safeMessage = htmlspecialchars($exception->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>ERP STOCK - Erreur</title><body style="font-family:Arial;padding:40px"><h1>Impossible de charger le module Articles</h1><p>' . $safeMessage . '</p><p>Vérifiez la connexion à la base stock_test.</p></body></html>';
}
