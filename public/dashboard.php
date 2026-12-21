<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/bootstrap.php';
require_once dirname(__DIR__) . '/app/helpers/auth.php';
require_once dirname(__DIR__) . '/app/models/StockModel.php';
require_once dirname(__DIR__) . '/app/controllers/DashboardController.php';

$db = Database::getConnection();
authRequireLogin();

$currentUser = authCurrentUser($db);
if (!$currentUser) {
header('Location: login.php');
exit;
}

$_SESSION['user_id'] = (int) $currentUser['id'];
authRequirePermission($db, 'dashboard.view');

$stockModel = new StockModel($db);
$controller = new DashboardController($stockModel);
$data = $controller->handle();

extract($data, EXTR_SKIP);
require dirname(__DIR__) . '/app/views/dashboard/index.php';
