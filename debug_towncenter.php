<?php
require_once __DIR__.'/app/Core/Database.php';
$pdo = \app\Core\Database::getInstance()->getConnection();
header('Content-Type: application/json');

// Buscar cualquier tienda con "town" o "center" en nombre
$stmt = $pdo->query("
    SELECT WhsCode, WhsName, U_Zona
    FROM MOVESA..OWHS
    WHERE LOWER(WhsName) LIKE '%town%'
       OR LOWER(WhsName) LIKE '%center%'
       OR LOWER(WhsCode) LIKE '%tc%'
    ORDER BY WhsName
");
$tiendas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ventas junio 2026 de esas tiendas
$ventas = [];
foreach ($tiendas as $t) {
    $c = $t['WhsCode'];
    $s = $pdo->prepare("
        SELECT T0.VENDEDOR, ISNULL(T4.NOMBRE,T0.VENDEDOR) AS NOMBRE,
               SUM(CONVERT(INT,T0.QUANTITY)) AS UNIDADES
        FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS T0
        LEFT JOIN MOVESA..PT_VW_USUARIOS T4
            ON T4.[USER]=T0.VENDEDOR COLLATE SQL_Latin1_General_CP850_CI_AS
        WHERE T0.DOCDATE BETWEEN '2026-06-01' AND '2026-06-30'
          AND T0.SUC_CODE=:c
          AND T0.CANAL IN ('CD','TELEVENTAS')
        GROUP BY T0.VENDEDOR, T4.NOMBRE
    ");
    $s->bindParam(':c', $c);
    $s->execute();
    $ventas[$c] = $s->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode(['tiendas'=>$tiendas, 'ventas_jun'=>$ventas], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
