<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/bootstrap.php';
require_once dirname(__DIR__) . '/app/helpers/auth.php';

require_once dirname(__DIR__) . '/app/models/UserModel.php';
require_once dirname(__DIR__) . '/app/services/UserService.php';
require_once dirname(__DIR__) . '/app/controllers/UserController.php';

try {
    $db = Database::getConnection();

    authRequireLogin();

    $currentUser = authCurrentUser($db);

    if (!$currentUser) {
        header('Location: login.php');
        exit;
    }

    $_SESSION['user_id'] = (int) $currentUser['id'];

    authRequirePermission($db, 'users.view');

    $model = new UserModel($db);
    $service = new UserService($db, $model);
    $controller = new UserController($db, $model, $service);

    extract($controller->handle(), EXTR_SKIP);

    require dirname(__DIR__) . '/app/views/users/index.php';

} catch (Throwable $exception) {
    error_log(
        '[ERP STOCK - USERS] ' . $exception->getMessage()
    );

    http_response_code(500);

    echo 'Une erreur est survenue lors du chargement du module Utilisateurs.';
}