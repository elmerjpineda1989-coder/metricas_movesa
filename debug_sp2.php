<?php
require 'app/Core/Database.php';
$db = app\Core\Database::getInstance()->getConnection();
$stmt = $db->query("EXEC sp_helptext 'MOVESA..SP_MOTOS_DASHBOARD_GENERAL'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
