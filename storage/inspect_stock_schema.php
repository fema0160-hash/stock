<?php
require "app/config/bootstrap.php";
$db = Database::getConnection();
foreach (["users","roles","permissions","role_permissions","user_roles"] as $table) {
    echo PHP_EOL . "===== " . $table . " =====" . PHP_EOL;
    $row = $db->query("SHOW CREATE TABLE " . $table)->fetch(PDO::FETCH_ASSOC);
    echo $row["Create Table"] . PHP_EOL;
}
