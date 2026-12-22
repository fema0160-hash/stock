<?php
declare(strict_types=1);

require_once dirname(__DIR__) . "/app/config/bootstrap.php";
require_once dirname(__DIR__) . "/app/helpers/auth.php";

 $db = Database::getConnection();
authRequireLogin();

 $currentUser = authCurrentUser($db);
if (!$currentUser) {
    header("Location: login.php");
    exit;
}

$_SESSION["user_id"] = (int) $currentUser["id"];
$userId = (int) $currentUser["id"];

 $canSettings = authHasPermission($db, $userId, "settings.manage");
$canUsers = authHasPermission($db, $userId, "users.view");
$canRoles = authHasPermission($db, $userId, "roles.manage");

if (!$canSettings && !$canUsers && !$canRoles) {
    http_response_code(403);
    exit("Accès refusé : permission insuffisante.");
}

 $pageTitle = "Paramètres";
$pageEyebrow = "CONFIGURATION / ADMINISTRATION";
$pageDescription = "Gestion des accès et des paramètres de votre ERP STOCK.";

require dirname(__DIR__) . "/app/views/settings/index.php";
