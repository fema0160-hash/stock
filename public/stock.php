<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/bootstrap.php';
require_once dirname(__DIR__) . '/app/helpers/auth.php';
require_once dirname(__DIR__) . '/app/models/StockModel.php';
require_once dirname(__DIR__) . '/app/services/StockService.php';
require_once dirname(__DIR__) . '/app/controllers/StockController.php';

$db = Database::getConnection();
authRequireLogin();
$currentUser = authCurrentUser($db);
if (!$currentUser) {
    header('Location: login.php');
    exit;
}
$_SESSION['user_id'] = (int) $currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = strtoupper((string) ($_POST['type'] ?? ''));
    $permission = match ($type) {
        'ENTRY' => 'stock.entry',
        'EXIT' => 'stock.exit',
        'ADJUSTMENT' => 'stock.adjust',
        default => 'stock.view',
    };
} else {
    $permission = (($_GET['view'] ?? 'overview') === 'history') ? 'stock.history' : 'stock.view';
}

authRequirePermission($db, $permission);

$model = new StockModel($db);
$service = new StockService($db);
$controller = new StockController($db, $model, $service);
$data = $controller->handle();

extract($data, EXTR_SKIP);
require __DIR__ . '/stock_index.php';
