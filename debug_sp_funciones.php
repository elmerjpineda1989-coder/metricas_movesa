<?php
/**
 * Diagnóstico: descubrir funciones del SP para asesores y estructura de metas
 */
error_reporting(E_ALL); ini_set('display_errors', 1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/app/Core/Database.php';
$pdo = \app\Core\Database::getInstance()->getConnection();

if (!$pdo) {
    echo json_encode(['error' => 'Sin conexión BD']);
    exit;
}

$planilla = '202606';
$out = [];

// 1. Tiendas con metas Junio 2026
try {
    $stmt = $pdo->prepare("EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION='KPI X TIENDA', @VENDEDOR=NULL, @PLANILLA=:p");
    $stmt->bindParam(':p', $planilla);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $out['kpi_tienda_count'] = count($rows);
    $out['kpi_tienda_cols']  = count($rows) > 0 ? array_keys($rows[0]) : [];
    $out['kpi_tienda_sample']= array_slice($rows, 0, 3);
} catch (Exception $e) {
    $out['kpi_tienda_error'] = $e->getMessage();
}

// 2. Intentar función ASESORES / KPI X VENDEDOR / VENDEDORES
$funciones_asesor = [
    'KPI X VENDEDOR',
    'KPI VENDEDOR',
    'ASESORES',
    'KPI X ASESOR',
    'META VENDEDOR',
    'META X VENDEDOR',
];

foreach ($funciones_asesor as $fn) {
    try {
        $sql = "EXEC MOVESA..SP_MOTOS_DASHBOARD_GENERAL @FUNCION=:fn, @VENDEDOR=NULL, @PLANILLA=:p";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':fn', $fn);
        $stmt->bindParam(':p', $planilla);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $out['funciones'][$fn] = [
            'rows'   => count($rows),
            'cols'   => count($rows) > 0 ? array_keys($rows[0]) : [],
            'sample' => array_slice($rows, 0, 2),
        ];
    } catch (Exception $e) {
        $out['funciones'][$fn] = ['error' => $e->getMessage()];
    }
}

// 3. Ventas Junio 2026 reales por tienda (canal CD+TELEVENTAS)
try {
    $stmt = $pdo->query("
        SELECT
            T0.SUC_CODE,
            ISNULL(T7.WHSNAME, T0.SUC_CODE) AS TIENDA,
            SUM(CONVERT(INT, T0.QUANTITY))   AS UNIDADES
        FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
        LEFT JOIN MOVESA..OWHS AS T7
            ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
        WHERE T0.DOCDATE BETWEEN '2026-06-01' AND '2026-06-30'
          AND T0.CANAL IN ('CD','TELEVENTAS')
        GROUP BY T0.SUC_CODE, T7.WHSNAME
        ORDER BY UNIDADES DESC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $out['ventas_jun26_tiendas_count'] = count($rows);
    $out['ventas_jun26_tiendas_top5']  = array_slice($rows, 0, 5);
} catch (Exception $e) {
    $out['ventas_jun26_tiendas_error'] = $e->getMessage();
}

// 4. Ventas Junio 2026 por asesor
try {
    $stmt = $pdo->query("
        SELECT TOP 10
            T0.VENDEDOR,
            ISNULL(T4.NOMBRE, T0.VENDEDOR)  AS NOMBRE,
            T0.SUC_CODE,
            ISNULL(T7.WHSNAME, T0.SUC_CODE) AS TIENDA,
            SUM(CONVERT(INT, T0.QUANTITY))   AS UNIDADES
        FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
        LEFT JOIN MOVESA..PT_VW_USUARIOS AS T4
            ON T4.[USER] = T0.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
        LEFT JOIN MOVESA..OWHS AS T7
            ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
        WHERE T0.DOCDATE BETWEEN '2026-06-01' AND '2026-06-30'
          AND T0.CANAL IN ('CD','TELEVENTAS')
        GROUP BY T0.VENDEDOR, T4.NOMBRE, T0.SUC_CODE, T7.WHSNAME
        ORDER BY UNIDADES DESC
    ");
    $out['ventas_jun26_asesores_top10'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $out['ventas_jun26_asesores_error'] = $e->getMessage();
}

$json = json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__ . '/debug_sp_funciones_output.json', $json);
echo $json;
