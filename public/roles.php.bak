<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/bootstrap.php';
require_once dirname(__DIR__) . '/app/helpers/auth.php';

require_once dirname(__DIR__) . '/app/models/RoleModel.php';
require_once dirname(__DIR__) . '/app/services/RoleService.php';
require_once dirname(__DIR__) . '/app/controllers/RoleController.php';

try {
    $db = Database::getConnection();

    authRequireLogin();

    $currentUser = authCurrentUser($db);

    if (!$currentUser) {
        header('Location: login.php');
        exit;
    }

    $_SESSION['user_id'] = (int) $currentUser['id'];

    authRequirePermission($db, 'roles.manage');

    $model = new RoleModel($db);
    $service = new RoleService($db, $model);
    $controller = new RoleController($db, $model, $service);

    extract($controller->handle(), EXTR_SKIP);

    require dirname(__DIR__) . '/app/views/roles/index.php';

} catch (Throwable $exception) {
    error_log(
        '[ERP STOCK - ROLES] ' . $exception->getMessage()
    );

    http_response_code(500);

    echo 'Une erreur est survenue lors du chargement du module Rôles.';
}
