<?php
require 'app/Core/Database.php';
$db = app\Core\Database::getInstance()->getConnection();
$stmt = $db->query("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION = 'KPI X TIENDA', @VENDEDOR = NULL, @PLANILLA = '202604'");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach(array_slice($rows, 0, 5) as $row) {
    echo $row['SUC_DESCRIPCION'] . "\n";
}
