<?php
require "app/config/bootstrap.php";
$db = Database::getConnection();
echo "===== PERMISSIONS =====" . PHP_EOL;
foreach ($db->query("SELECT code, module, name FROM permissions ORDER BY module, code")->fetchAll(PDO::FETCH_ASSOC) as $p) {
    echo $p["code"] . " | " . $p["module"] . " | " . $p["name"] . PHP_EOL;
}
echo PHP_EOL . "===== PERMISSIONS ADMIN =====" . PHP_EOL;
foreach ($db->query("SELECT p.code FROM role_permissions rp INNER JOIN roles r ON r.id = rp.role_id INNER JOIN permissions p ON p.id = rp.permission_id WHERE r.code = 'ADMIN' ORDER BY p.code")->fetchAll(PDO::FETCH_COLUMN) as $code) {
    echo $code . PHP_EOL;
}
