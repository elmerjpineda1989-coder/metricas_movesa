<?php
// Diagnóstico: combinaciones únicas de REGION + U_ZONA para entender qué representa T0.REGION
require_once 'app/Core/Database.php';
$db = \app\Core\Database::getInstance()->getConnection();

$sql = "
    SELECT
        T0.REGION,
        T7.U_ZONA,
        T0.SUC_CODE AS ALMACEN_VENTA,
        ISNULL(T7.WHSNAME,'(sin match OWHS)') AS NOMBRE_TIENDA,
        COUNT(*) AS VENTAS
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    LEFT JOIN MOVESA..OWHS AS T7 ON T7.WhsCode = T0.SUC_CODE COLLATE SQL_Latin1_General_CP850_CI_AS
    WHERE T0.CANAL IN ('CD','TELEVENTAS')
      AND T0.DOCDATE >= CONVERT(DATE,'2026-04-01',120)
      AND T0.DOCDATE <= CONVERT(DATE,'2026-04-30',120)
      AND T0.REGION IS NOT NULL
    GROUP BY T0.REGION, T7.U_ZONA, T0.SUC_CODE, T7.WHSNAME
    ORDER BY T0.REGION, T7.U_ZONA, T0.SUC_CODE
";

$stmt = $db->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
