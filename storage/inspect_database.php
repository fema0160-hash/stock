<?php
require "app/config/bootstrap.php";
$db = Database::getConnection();
$tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    echo PHP_EOL . "--- " . $table . " ---" . PHP_EOL;
    $columns = $db->query("SHOW COLUMNS FROM `" . $table . "`")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo $column["Field"] . " : " . $column["Type"] . PHP_EOL;
    }
}
