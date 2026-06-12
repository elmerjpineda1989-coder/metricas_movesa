<?php
// Diagnóstico: qué zona asigna el SP a SUC55 y SUC56
require_once 'app/Core/Database.php';
$db = \app\Core\Database::getInstance()->getConnection();

// Ejecutar el SP igual que lo hace DashboardController
$sql = "EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA'";
$stmt = $db->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filtrar solo SUC55 y SUC56, o mostrar todos con zona
$result = array_filter($rows, function($r) { return in_array(trim($r['SUC_CODE'] ?? ''), ['SUC55','SUC56']); });

header('Content-Type: application/json');
echo json_encode([
    'total_rows' => count($rows),
    'suc55_56' => array_values($result),
    'all_zones' => array_values(array_unique(array_column($rows, 'SUC_ZONA')))
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
