<?php
/**
 * Ventas semanales Ene-May 2026 para los 12 modelos de la Promo Semana del 10%
 * Escribe resultado a modelos_promo_output.json
 */
error_reporting(E_ALL); ini_set('display_errors', 0);

$host='192.168.1.3,1433'; $db='MOVESA'; $user='rjovel'; $pass='Jovelo32';
try {
    $pdo = new PDO("sqlsrv:Server=$host;Database=$db;TrustServerCertificate=1;LoginTimeout=15", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET LANGUAGE us_english; SET DATEFORMAT ymd;");
} catch (Exception $e) {
    $out = json_encode(['error'=>$e->getMessage()]);
    file_put_contents(__DIR__.'/modelos_promo_output.json', $out);
    echo $out; exit;
}

// Primero explorar qué modelos existen con esos patrones
$explorar_sql = "
    SELECT DISTINCT T0.MODELO, SUM(CONVERT(INT,T0.QUANTITY)) AS TOTAL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-01-01' AND '2026-05-31'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND (
           T0.MODELO LIKE '%SX2%'
        OR T0.MODELO LIKE '%CRX%'
        OR T0.MODELO LIKE '%MG150%'
        OR T0.MODELO LIKE '%NITRO%'
        OR T0.MODELO LIKE '%ZM150%'
        OR T0.MODELO LIKE '%MAXX%'
        OR T0.MODELO LIKE '%AKTIVA%'
        OR T0.MODELO LIKE '%RAPID%'
        OR T0.MODELO LIKE '%ZIGO%'
        OR T0.MODELO LIKE '%ECO%'
      )
    GROUP BY T0.MODELO
    ORDER BY TOTAL DESC
";
$pdo2 = $pdo->prepare($explorar_sql);
$pdo2->execute();
$modelos_db = $pdo2->fetchAll();

// Datos semanales por modelo (todos los patrones juntos)
$semanal_sql = "
    SELECT
        DATEPART(WEEK, T0.DOCDATE)                              AS SEMANA,
        CONVERT(VARCHAR(10), MIN(T0.DOCDATE), 120)              AS SEMANA_INI,
        T0.MODELO,
        SUM(CONVERT(INT, T0.QUANTITY))                          AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD)        AS USD_TOTAL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-01-01' AND '2026-05-31'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND (
           T0.MODELO LIKE '%SX2%'
        OR T0.MODELO LIKE '%CRX%'
        OR T0.MODELO LIKE '%MG150%'
        OR T0.MODELO LIKE '%NITRO%'
        OR T0.MODELO LIKE '%ZM150%'
        OR T0.MODELO LIKE '%MAXX%'
        OR T0.MODELO LIKE '%AKTIVA%'
        OR T0.MODELO LIKE '%RAPID%'
        OR T0.MODELO LIKE '%ZIGO%'
        OR T0.MODELO LIKE '%ECO%'
      )
    GROUP BY DATEPART(WEEK, T0.DOCDATE), T0.MODELO
    ORDER BY SEMANA, T0.MODELO
";
$stmt = $pdo->prepare($semanal_sql);
$stmt->execute();
$semanal = $stmt->fetchAll();

// Total por modelo (resumen)
$total_modelo_sql = "
    SELECT
        T0.MODELO,
        T0.MARCA,
        T0.SEGMENTO,
        SUM(CONVERT(INT, T0.QUANTITY))                          AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO,
        SUM(T0.TOTAL_CONTADO_USD + T0.TOTAL_CREDITO_USD)        AS USD_TOTAL
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-01-01' AND '2026-05-31'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND (
           T0.MODELO LIKE '%SX2%'
        OR T0.MODELO LIKE '%CRX%'
        OR T0.MODELO LIKE '%MG150%'
        OR T0.MODELO LIKE '%NITRO%'
        OR T0.MODELO LIKE '%ZM150%'
        OR T0.MODELO LIKE '%MAXX%'
        OR T0.MODELO LIKE '%AKTIVA%'
        OR T0.MODELO LIKE '%RAPID%'
        OR T0.MODELO LIKE '%ZIGO%'
        OR T0.MODELO LIKE '%ECO%'
      )
    GROUP BY T0.MODELO, T0.MARCA, T0.SEGMENTO
    ORDER BY UNIDADES DESC
";
$stmt2 = $pdo->prepare($total_modelo_sql);
$stmt2->execute();
$totales = $stmt2->fetchAll();

// Mayo específico (semana 22 = semana promo)
$mayo_semana_sql = "
    SELECT
        DATEPART(WEEK, T0.DOCDATE)                              AS SEMANA,
        T0.MODELO,
        SUM(CONVERT(INT, T0.QUANTITY))                          AS UNIDADES,
        SUM(CASE WHEN T0.CARDCODE LIKE 'SK%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CREDITO,
        SUM(CASE WHEN T0.CARDCODE LIKE 'CL%' THEN CONVERT(INT,T0.QUANTITY) ELSE 0 END) AS CONTADO
    FROM MOVESA..PT_VW_GENERAL_VENTAS_MOTOS AS T0
    WHERE T0.DOCDATE BETWEEN '2026-05-01' AND '2026-05-31'
      AND T0.CANAL IN ('CD','TELEVENTAS')
      AND (
           T0.MODELO LIKE '%SX2%'
        OR T0.MODELO LIKE '%CRX%'
        OR T0.MODELO LIKE '%MG150%'
        OR T0.MODELO LIKE '%NITRO%'
        OR T0.MODELO LIKE '%ZM150%'
        OR T0.MODELO LIKE '%MAXX%'
        OR T0.MODELO LIKE '%AKTIVA%'
        OR T0.MODELO LIKE '%RAPID%'
        OR T0.MODELO LIKE '%ZIGO%'
        OR T0.MODELO LIKE '%ECO%'
      )
    GROUP BY DATEPART(WEEK, T0.DOCDATE), T0.MODELO
    ORDER BY SEMANA, UNIDADES DESC
";
$stmt3 = $pdo->prepare($mayo_semana_sql);
$stmt3->execute();
$mayo_semanal = $stmt3->fetchAll();

$result = [
    'db_status'    => 'live',
    'generado'     => date('Y-m-d H:i:s'),
    'modelos_db'   => $modelos_db,
    'semanal'      => $semanal,
    'totales'      => $totales,
    'mayo_semanal' => $mayo_semanal,
];

$json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__.'/modelos_promo_output.json', $json);
echo $json;
